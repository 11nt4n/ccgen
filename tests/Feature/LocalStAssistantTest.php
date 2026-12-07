<?php
namespace Tests\Feature;
use App\Domain\Submissions\LocalAssistant;
use App\Domain\Submissions\SourceExtractor;
use App\Domain\Submissions\StructuredDraft;
use App\Jobs\SuggestStField;
use App\Models\Project;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class LocalStAssistantTest extends TestCase {
 use RefreshDatabase;
 private function setupProject(): array {
  $this->seed();Storage::fake('private');Queue::fake();
  config(['services.ai.enabled'=>true,'services.ai.model'=>'qwen3.5:9b','services.ai.ollama_url'=>'http://ollama:11434']);
  Http::preventStrayRequests();Http::fake(['*/api/tags'=>Http::response(['models'=>[['name'=>'qwen3.5:9b']]])]);
  $user=User::factory()->create();$version=DB::table('st_form_versions')->where('eal','EAL2')->latest('id')->first();$package=DB::table('eal_packages')->find($version->eal_package_id);
  $this->actingAs($user)->post(route('projects.store'),['name'=>'AI Test','toe_name'=>'Test TOE','standard_id'=>$package->standard_id,'eal_package_id'=>$package->id,'editor_mode'=>'structured'])->assertRedirect();
  return [$user,Project::where('created_by',$user->id)->latest('id')->firstOrFail()];
 }
 private function upload(Project $project): void {
  $this->post(route('projects.assistant.upload',$project),['file'=>UploadedFile::fake()->createWithContent('PRD.txt',"The product name is Example Vault. The product stores encrypted documents.\n\nPlanned functionality is not proof of implementation."),'kind'=>'product'])->assertRedirect();
 }
 private function generate(Project $project): object {
  $this->post(route('projects.assistant.request',$project),['section'=>'introduction','field'=>'description'])->assertRedirect();
  return DB::table('st_ai_suggestions')->where('project_id',$project->id)->latest('id')->first();
 }
 private function complete(object $run): void {
  $snapshot=json_decode($run->input_snapshot,true);
  $result=['value'=>'Example Vault stores encrypted documents.','explanation'=>'Draf berdasarkan deskripsi produk; konfirmasikan implementasi.','missing_questions'=>['Apakah fungsi tersebut sudah diimplementasikan?'],'citations'=>[['chunk_id'=>$snapshot['sources'][0]['chunk_id'],'quote'=>'The product name is Example Vault.']]];
  Http::fake(['*/api/chat'=>Http::response(['message'=>['content'=>json_encode($result)]])]);
  app()->call([new SuggestStField($run->id),'handle']);
 }
 public function test_upload_retrieve_generate_review_apply_one_field_and_audit(): void {
  [$user,$project]=$this->setupProject();$this->upload($project);
  $source=DB::table('st_ai_documents')->first();
  Storage::disk('private')->assertExists($source->path);
  $this->get(route('projects.assistant.source',[$project,$source->id]))->assertOk()->assertSee('The product name is Example Vault.');
  $this->get(route('projects.assistant.index',[$project,'history'=>1]))->assertOk()->assertSee('Bantu isi Security Target');
  $run=$this->generate($project);Queue::assertPushed(SuggestStField::class);$this->complete($run);
  $this->assertDatabaseHas('st_ai_suggestions',['id'=>$run->id,'status'=>'completed']);
  $this->assertArrayNotHasKey('description',app(StructuredDraft::class)->state($project)['sections']['introduction']['values']);
  $url=route('projects.assistant.apply',[$project,$run->id]);
  $this->post($url,['revision'=>0])->assertSessionHasErrors('confirm_review');
  $this->post($url,['revision'=>0,'confirm_review'=>1])->assertRedirect();
  $state=app(StructuredDraft::class)->state($project);
  $this->assertSame('Example Vault stores encrypted documents.',$state['sections']['introduction']['values']['description']);
  $this->assertSame('Test TOE',$state['sections']['introduction']['values']['toe_name']);
  $this->assertFalse($state['ready']);
  $this->post($url,['revision'=>1,'confirm_review'=>1])->assertStatus(409);
  $this->assertDatabaseHas('audit_logs',['project_id'=>$project->id,'action'=>'st.ai.applied']);
 }
 public function test_access_sources_and_writes_are_project_scoped(): void {
  [$user,$project]=$this->setupProject();$this->upload($project);
  $source=DB::table('st_ai_documents')->first();$run=$this->generate($project);
  $outsider=User::factory()->create();$this->actingAs($outsider);
  $this->get(route('projects.assistant.index',$project))->assertForbidden();
  $this->get(route('projects.assistant.source',[$project,$source->id]))->assertForbidden();
  $this->get(route('projects.assistant.download',[$project,$source->id]))->assertForbidden();
  $this->post(route('projects.assistant.apply',[$project,$run->id]),['revision'=>0,'confirm_review'=>1])->assertForbidden();
  $this->delete(route('projects.assistant.remove',[$project,$source->id]))->assertForbidden();
 }
 public function test_stale_revision_or_deactivated_source_cannot_overwrite(): void {
  [$user,$project]=$this->setupProject();$this->upload($project);$run=$this->generate($project);$this->complete($run);
  app(StructuredDraft::class)->save($project,'introduction',['description'=>'Human reviewed content'],0,$user->id);
  $this->post(route('projects.assistant.apply',[$project,$run->id]),['revision'=>1,'confirm_review'=>1,'allow_overwrite'=>1])->assertStatus(409);
  $run2=$this->generate($project);$this->complete($run2);
  $this->post(route('projects.assistant.apply',[$project,$run2->id]),['revision'=>1,'confirm_review'=>1])->assertStatus(422);
  $source=DB::table('st_ai_documents')->first();
  $this->delete(route('projects.assistant.remove',[$project,$source->id]))->assertRedirect();
  $this->post(route('projects.assistant.apply',[$project,$run2->id]),['revision'=>1,'confirm_review'=>1,'allow_overwrite'=>1])->assertStatus(409);
  $this->assertSame('Human reviewed content',app(StructuredDraft::class)->state($project)['sections']['introduction']['values']['description']);
 }
 public function test_fabricated_citation_is_rejected_and_missing_information_is_not_applied(): void {
  [$user,$project]=$this->setupProject();$this->upload($project);
  $assistant=app(LocalAssistant::class);$snapshot=$assistant->snapshot($project,'introduction','description');
  $result=['value'=>'','explanation'=>'Informasi belum cukup.','missing_questions'=>['Apa konfigurasi evaluasi?'],'citations'=>[]];
  $this->assertFalse($assistant->validateResult($result,$snapshot)['applicable']);
  $result['value']='Invented security claim';$result['citations']=[['chunk_id'=>$snapshot['sources'][0]['chunk_id'],'quote'=>'This invented quote does not exist.']];
  $this->expectException(\RuntimeException::class);$assistant->validateResult($result,$snapshot);
 }
 public function test_pdf_docx_extraction_and_xml_entity_rejection(): void {
  $extractor=app(SourceExtractor::class);
  $pdf=new Dompdf;$pdf->loadHtml('<h1>Product extraction example</h1>');$pdf->render();
  $result=$extractor->extract(UploadedFile::fake()->createWithContent('product.pdf',$pdf->output()));
  $this->assertStringContainsString('Product extraction example',$result['chunks'][0]['content']);
  $this->assertSame('Halaman 1',$result['chunks'][0]['locator']);
  $path=tempnam(storage_path('framework'),'docx');$zip=new \ZipArchive;$zip->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE);
  $zip->addFromString('word/document.xml','<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Verified DOCX paragraph</w:t></w:r></w:p></w:body></w:document>');$zip->close();
  try{$result=$extractor->extract(new UploadedFile($path,'test.docx',null,null,true));$this->assertSame('Verified DOCX paragraph',$result['chunks'][0]['content']);}finally{unlink($path);}
  $path=tempnam(storage_path('framework'),'docx');$zip=new \ZipArchive;$zip->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE);$zip->addFromString('word/document.xml','<!DOCTYPE doc [<!ENTITY secret SYSTEM "file:///etc/passwd">]><doc>&secret;</doc>');$zip->close();
  try{$this->expectException(\Illuminate\Validation\ValidationException::class);$extractor->extract(new UploadedFile($path,'bad.docx',null,null,true));}finally{unlink($path);}
 }
 public function test_missing_product_source_unknown_field_and_busy_request_are_rejected(): void {
  [$user,$project]=$this->setupProject();
  $this->post(route('projects.assistant.request',$project),['section'=>'introduction','field'=>'description'])->assertSessionHasErrors('ai');
  $this->upload($project);
  $this->post(route('projects.assistant.request',$project),['section'=>'introduction','field'=>'invented_field'])->assertStatus(422);
  $this->generate($project);
  $this->post(route('projects.assistant.request',$project),['section'=>'introduction','field'=>'description'])->assertStatus(409);
 }
}
