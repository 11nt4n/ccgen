<?php
namespace Tests\Feature;
use App\Domain\Submissions\{LocalAssistant,SourceCodeExtractor,StructuredDraft};
use App\Jobs\FillStBatch;
use App\Models\{Project,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Http,Queue,Storage};
use Tests\TestCase;

class SourceCodeAssistantTest extends TestCase {
 use RefreshDatabase;
 private function archive(array $files): UploadedFile {
  $path=tempnam(sys_get_temp_dir(),'ccgen-code-');$zip=new \ZipArchive;$zip->open($path,\ZipArchive::OVERWRITE);
  foreach($files as $name=>$body)$zip->addFromString($name,$body);$zip->close();
  return new UploadedFile($path,'source.zip','application/zip',null,true);
 }
 private function project(): Project {
  $this->seed();Storage::fake('private');Queue::fake();config(['source_sandbox.enabled'=>false]);
  config(['services.ai.enabled'=>true,'services.ai.model'=>'qwen3.5:9b','services.ai.ollama_url'=>'http://ollama:11434']);
  Http::preventStrayRequests();Http::fake(['*/api/tags'=>Http::response(['models'=>[['name'=>'qwen3.5:9b']]])]);
  $user=User::factory()->create();$version=DB::table('st_form_versions')->where('eal','EAL1')->latest('id')->first();$package=DB::table('eal_packages')->find($version->eal_package_id);
  $this->actingAs($user)->post(route('projects.store'),['name'=>'Source code QA','toe_name'=>'Manual TOE','standard_id'=>$package->standard_id,'eal_package_id'=>$package->id,'editor_mode'=>'structured'])->assertRedirect();
  return Project::where('created_by',$user->id)->latest('id')->firstOrFail();
 }
 public function test_code_archive_is_private_indexed_redacted_and_located_without_execution(): void {
  $project=$this->project();
  $zip=$this->archive(['app/Controller.php'=>"<?php\n// Manages product documents.\n".'$password = "do-not-index-this";'."\n".'file_put_contents("SHOULD-NOT-EXIST.txt","executed");',
   'README.md'=>"Example Product manages documents.\nVersion 0.1.",'.env'=>'APP_KEY=not-for-ai','vendor/lib.php'=>'dependency-noise','data.sqlite'=>'private-database']);
  $this->postJson(route('projects.assistant.upload',$project),['file'=>$zip,'kind'=>'product'])->assertCreated()->assertJsonPath('analysis.executed',false);
  $source=DB::table('st_ai_documents')->where('project_id',$project->id)->first();
  $this->assertSame('source_code',$source->source_type);Storage::disk('private')->assertExists($source->path);
  $report=json_decode($source->analysis_report,true);$this->assertCount(2,$report['indexed_files']);$this->assertCount(3,$report['skipped_files']);
  $text=DB::table('st_ai_chunks')->where('document_id',$source->id)->pluck('content')->implode("\n");
  $this->assertStringNotContainsString('do-not-index-this',$text);$this->assertStringNotContainsString('not-for-ai',$text);$this->assertStringContainsString('[REDACTED]',$text);
  $this->assertFalse(file_exists(base_path('SHOULD-NOT-EXIST.txt')));
  $this->get(route('projects.assistant.source',[$project,$source->id]))->assertOk()->assertSee('app/Controller.php:L1-L4')->assertSee('File yang dilewati');
  $snapshot=app(LocalAssistant::class)->snapshot($project,'introduction','description');
  $this->assertSame('source_code',$snapshot['sources'][0]['source_type']);
  $this->actingAs(User::factory()->create())->get(route('projects.assistant.source',[$project,$source->id]))->assertForbidden();
  $this->get(route('projects.assistant.download',[$project,$source->id]))->assertForbidden();
 }
 public function test_unsafe_zip_paths_are_rejected_without_storing_source(): void {
  $project=$this->project();
  foreach(['../escape.php','C:/escape.php','/absolute.php','safe/../../escape.php','folder/file.php:ads'] as $name){
   $this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive([$name=>'<?php echo 1;']),'kind'=>'product'])->assertUnprocessable();
  }
  $this->assertDatabaseCount('st_ai_documents',0);
 }
 public function test_symlinks_and_bombs_are_rejected(): void {
  $project=$this->project();$file=$this->archive(['link.php'=>'target.php']);$zip=new \ZipArchive;$zip->open($file->getRealPath());$zip->setExternalAttributesName('link.php',\ZipArchive::OPSYS_UNIX,0120777<<16);$zip->close();
  $this->postJson(route('projects.assistant.upload',$project),['file'=>$file,'kind'=>'product'])->assertUnprocessable();
  $this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['bomb.txt'=>str_repeat('x',1100000)]),'kind'=>'product'])->assertUnprocessable();
 }
 public function test_archive_with_only_excluded_files_and_code_as_standard_are_rejected(): void {
  $project=$this->project();
  $this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['.env'=>'SECRET=x','lan.env'=>'SECRET=y','secrets.php'=>'<?php return [];','smtp.json'=>'{}','node_modules/index.js'=>'ignored']),'kind'=>'product'])->assertUnprocessable();
  $this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['app.php'=>'<?php echo 1;']),'kind'=>'standard'])->assertUnprocessable();
 }
 public function test_source_code_drives_reviewable_batch_with_file_line_citations(): void {
  $project=$this->project();
  $this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['README.md'=>'Example Product manages documents.','src/documents.php'=>'<?php function listDocuments() { return []; }']),'kind'=>'product'])->assertCreated();
  $response=$this->postJson(route('projects.assistant.batches.start',$project),['scope'=>'starter'])->assertAccepted();$id=$response->json('batch_id');
  Http::fake(['*/api/chat'=>function($request){
   $this->assertStringContainsString('not proof of runtime behaviour',$request['messages'][0]['content']);
   $input=json_decode($request['messages'][1]['content'],true);$results=[];
   foreach($input['fields'] as $alias=>$field){
    $source=collect($input['sources'])->first(fn($s)=>in_array($s['chunk_id'],$field['allowed_chunk_ids'])&&str_contains($s['content'],'Example Product'));
    $results[$alias]=['value'=>'Example Product','explanation'=>'Berdasarkan sumber kode; perlu tinjauan.','missing_questions'=>[],'citations'=>[['chunk_id'=>$source['chunk_id'],'quote'=>'Example Product manages documents.']]];
   }
   return Http::response(['message'=>['content'=>json_encode($results)]]);
  }]);
  app()->call([new FillStBatch($id),'handle']);
  $run=DB::table('st_ai_suggestions')->where('batch_id',$id)->where('status','completed')->first();$this->assertNotNull($run);
  $result=json_decode($run->result,true);$this->assertStringStartsWith('README.md:L',$result['citations'][0]['locator']);
  $state=app(StructuredDraft::class)->state($project);$this->assertEmpty($state['sections'][$run->section_key]['values'][$run->field_key]??null);
  $this->postJson(route('projects.assistant.batches.apply',[$project,$id]),['suggestions'=>[$run->id],'revisions'=>[$run->section_key=>0]])->assertUnprocessable();
  $this->postJson(route('projects.assistant.batches.apply',[$project,$id]),['confirm_review'=>true,'suggestions'=>[$run->id],'revisions'=>[$run->section_key=>0]])->assertOk();
  $state=app(StructuredDraft::class)->state($project);$this->assertSame('Example Product',$state['sections'][$run->section_key]['values'][$run->field_key]);$this->assertSame('Manual TOE',$state['sections']['introduction']['values']['toe_name']);
 }
 public function test_execution_is_blocked_without_sandbox_and_bad_commands_or_members_are_rejected(): void {
  $project=$this->project();$this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['app.py'=>'print("fixture")']),'kind'=>'product'])->assertCreated();$id=DB::table('st_ai_documents')->value('id');
  $payload=['document_id'=>$id,'runtime'=>'python','command'=>['python','app.py'],'confirm'=>true];
  $this->postJson(route('projects.assistant.execute',$project),$payload)->assertStatus(503);
  $this->assertDatabaseCount('st_source_runs',0);\Illuminate\Support\Facades\Queue::assertNotPushed(\App\Jobs\ExecuteSourceCode::class);
  $this->postJson(route('projects.assistant.execute',$project),array_replace($payload,['command'=>['cmd.exe','/c','whoami']]))->assertUnprocessable();
  $this->postJson(route('projects.assistant.execute',$project),array_replace($payload,['confirm'=>false]))->assertUnprocessable();
  $this->actingAs(User::factory()->create())->postJson(route('projects.assistant.execute',$project),$payload)->assertForbidden();
 }
 public function test_execution_log_is_rag_evidence_and_becomes_stale_when_code_is_removed(): void {
  $project=$this->project();$this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['app.py'=>'print("fixture")']),'kind'=>'product'])->assertCreated();$source=DB::table('st_ai_documents')->first();
  config(['source_sandbox.images.python'=>'fixture:test-only']);
  $mock=$this->mock(\App\Domain\Submissions\SourceSandbox::class);
  $mock->shouldReceive('health')->andReturn(['ready'=>true,'message'=>'TEST MOCK ONLY']);
  $mock->shouldReceive('execute')->once()->andReturn(['exit_code'=>0,'output'=>'TEST MOCK ONLY: fixture executed.','mode'=>'sandbox','scope'=>'indexed files']);
  $response=$this->postJson(route('projects.assistant.execute',$project),['document_id'=>$source->id,'runtime'=>'python','command'=>['python','app.py'],'confirm'=>true])->assertAccepted();
  $id=$response->json('run_id');Queue::assertPushed(\App\Jobs\ExecuteSourceCode::class);
  $this->postJson(route('projects.assistant.execute',$project),['document_id'=>$source->id,'runtime'=>'python','command'=>['python','app.py'],'confirm'=>true])->assertConflict();
  app()->call([new \App\Jobs\ExecuteSourceCode($id),'handle']);
  $run=DB::table('st_source_runs')->find($id);$this->assertSame('completed',$run->status);$this->assertSame(0,$run->exit_code);
  $this->get(route('projects.assistant.source',[$project,$run->evidence_document_id]))->assertOk()->assertSee('TEST MOCK ONLY');
  $snapshot=app(LocalAssistant::class)->snapshot($project,'introduction','description');
  $runtime=array_values(array_filter($snapshot['sources'],fn($c)=>$c['source_type']==='runtime'));$this->assertNotEmpty($runtime);
  $this->assertTrue(app(LocalAssistant::class)->sourcesActive($project->id,['sources'=>$runtime]));
  DB::table('st_ai_documents')->where('id',$source->id)->update(['deleted_at'=>now()]);
  $this->assertFalse(app(LocalAssistant::class)->sourcesActive($project->id,['sources'=>$runtime]));
 }
 public function test_duplicate_and_windows_reserved_zip_paths_are_rejected(): void {
  $project=$this->project();
  foreach([['A.php'=>'one','a.php'=>'two'],['nul.php'=>'invalid'],['safe/name. '=>'invalid']] as $files)$this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive($files),'kind'=>'product'])->assertUnprocessable();
 }
 public function test_retrieval_prefers_product_overview_not_repetitive_test_assertions_and_rejects_name_only_description(): void {
  $project=$this->project();$this->postJson(route('projects.assistant.upload',$project),['file'=>$this->archive(['README.md'=>'Secure Vault is a document storage application with browser encryption and a PHP API.','tests/legacy.php'=>str_repeat('Secure Vault test output ',100),'src/product.php'=>'<?php function storeDocument($document) { return $document; }']),'kind'=>'product'])->assertCreated();
  $assistant=app(LocalAssistant::class);$snapshot=$assistant->snapshot($project,'introduction','description');
  $this->assertStringStartsWith('README.md:L',$snapshot['sources'][0]['locator']);
  foreach($snapshot['sources'] as $chunk)$this->assertStringNotContainsString('tests/legacy.php',$chunk['locator']);
  $schema=$assistant->outputSchema($snapshot['definition'],$snapshot['sources']);
  foreach($schema['properties']['citations']['items']['anyOf'] as $variant){
   $id=$variant['properties']['chunk_id']['const'];$source=collect($snapshot['sources'])->firstWhere('chunk_id',$id);
   foreach($variant['properties']['quote']['enum'] as $quote)$this->assertStringContainsString($quote,preg_replace('/\s+/u',' ',$source['content']));
  }
  $this->expectException(\RuntimeException::class);
  $assistant->validateResult(['value'=>'Secure Vault','explanation'=>'Nama saja bukan deskripsi.','missing_questions'=>[],'citations'=>[['chunk_id'=>$snapshot['sources'][0]['chunk_id'],'quote'=>'Secure Vault is a document storage application']]],$snapshot);
 }
}