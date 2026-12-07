<?php
namespace Tests\Feature;
use App\Domain\Submissions\{LocalAssistant,StBatchAssistant,StructuredDraft};
use App\Jobs\FillStBatch;
use App\Models\{Project,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Http,Queue,Storage};
use Tests\TestCase;
class StAiBatchTest extends TestCase {
 use RefreshDatabase;
 private function setupProject(): array {
  $this->seed();Storage::fake('private');Queue::fake();
  config(['services.ai.enabled'=>true,'services.ai.model'=>'qwen3.5:9b','services.ai.ollama_url'=>'http://ollama:11434']);
  Http::preventStrayRequests();Http::fake(['*/api/tags'=>Http::response(['models'=>[['name'=>'qwen3.5:9b']]])]);
  $user=User::factory()->create();$version=DB::table('st_form_versions')->where('eal','EAL2')->latest('id')->first();$package=DB::table('eal_packages')->find($version->eal_package_id);
  $this->actingAs($user)->post(route('projects.store'),['name'=>'Batch AI','toe_name'=>'Test TOE','standard_id'=>$package->standard_id,'eal_package_id'=>$package->id,'editor_mode'=>'structured'])->assertRedirect();
  $project=Project::where('created_by',$user->id)->latest('id')->firstOrFail();
  $this->postJson(route('projects.assistant.upload',$project),['file'=>UploadedFile::fake()->createWithContent('PRD.txt','The product name is Example Vault. The developer is Example Labs. The version is 1.0.'),'kind'=>'product'])->assertCreated();
  return [$user,$project];
 }
 private function completed(Project $project): array {
  $response=$this->postJson(route('projects.assistant.batches.start',$project),['scope'=>'starter'])->assertAccepted();$id=$response->json('batch_id');
  Http::fake(['*/api/chat'=>function($request){
   $input=json_decode($request['messages'][1]['content'],true);$results=[];
   foreach($input['fields'] as $alias=>$definition)$results[$alias]=['value'=>'Example Vault','explanation'=>'Sesuai sumber, perlu review.','missing_questions'=>[],'citations'=>[['chunk_id'=>$definition['allowed_chunk_ids'][0],'quote'=>'The product name is Example Vault.']]];
   return Http::response(['message'=>['content'=>json_encode($results)]]);
  }]);
  app()->call([new FillStBatch($id),'handle']);
  return [$id,DB::table('st_ai_suggestions')->where('batch_id',$id)->where('status','completed')->pluck('id')->all()];
 }
 public function test_batch_reviews_multiple_fields_before_applying_and_preserves_manual_changes(): void {
  [$user,$project]=$this->setupProject();
  $this->get(route('projects.workbench',$project))->assertOk()->assertSee('data-st-ai',false)->assertDontSee('Bantu isi dari dokumen');
  [$batch,$ids]=$this->completed($project);$this->assertCount(3,$ids);Queue::assertPushed(FillStBatch::class);
  $draft=app(StructuredDraft::class);$before=$draft->state($project);$field=DB::table('st_ai_suggestions')->find($ids[0])->field_key;$this->assertTrue(StBatchAssistant::empty($before['sections']['introduction']['values'][$field]??null));
  $draft->save($project,'introduction',['toe_name'=>'Manual product name'],0,$user->id);
  $payload=['confirm_review'=>true,'suggestions'=>$ids,'revisions'=>['introduction'=>1]];
  $this->postJson(route('projects.assistant.batches.apply',[$project,$batch]),array_diff_key($payload,['confirm_review'=>1]))->assertUnprocessable();
  $this->postJson(route('projects.assistant.batches.apply',[$project,$batch]),$payload)->assertOk();
  $state=$draft->state($project);$this->assertSame(2,$state['sections']['introduction']['revision']);
  $this->assertSame('Manual product name',$state['sections']['introduction']['values']['toe_name']);
  $this->assertSame('Example Vault',$state['sections']['introduction']['values'][$field]);
  $this->postJson(route('projects.assistant.batches.apply',[$project,$batch]),$payload)->assertConflict();
 }
 public function test_manual_target_edits_and_removed_sources_block_apply_and_cancellation_stops_work(): void {
  [$user,$project]=$this->setupProject();[$batch,$ids]=$this->completed($project);
  $field=DB::table('st_ai_suggestions')->find($ids[0])->field_key; app(StructuredDraft::class)->save($project,'introduction',[$field=>'Human title'],0,$user->id);
  $this->postJson(route('projects.assistant.batches.apply',[$project,$batch]),['confirm_review'=>true,'suggestions'=>$ids,'revisions'=>['introduction'=>1]])->assertConflict();
  $this->postJson(route('projects.assistant.batches.cancel',[$project,$batch]))->assertNoContent();
  $count=DB::table('st_ai_suggestions')->count();app()->call([new FillStBatch($batch),'handle']);$this->assertSame($count,DB::table('st_ai_suggestions')->count());
  DB::table('st_ai_documents')->where('project_id',$project->id)->update(['deleted_at'=>now()]);
  $this->postJson(route('projects.assistant.batches.apply',[$project,$batch]),['confirm_review'=>true,'suggestions'=>[$ids[1]],'revisions'=>['introduction'=>1]])->assertConflict();
 }
 public function test_panel_and_batch_are_project_scoped_and_skip_existing_values(): void {
  [$user,$project]=$this->setupProject();app(StructuredDraft::class)->save($project,'introduction',['st_title'=>'Manual'],0,$user->id);
  $targets=app(StBatchAssistant::class)->targets(app(StructuredDraft::class)->state($project),'starter');$this->assertNotContains('st_title',array_column($targets,'field'));
  $this->actingAs(User::factory()->create())->getJson(route('projects.assistant.panel',$project))->assertForbidden();
  $this->postJson(route('projects.assistant.batches.start',$project),['scope'=>'starter'])->assertForbidden();
 }
 public function test_ai_upload_limit_is_independent_of_editor_requests_and_still_enforced(): void {
  [$user,$project]=$this->setupProject();
  for($i=0;$i<12;$i++){
   $response=$this->postJson(route('projects.structured.position',$project),['section'=>'introduction']);
   $this->assertNotSame(429,$response->status());
  }
  for($i=0;$i<9;$i++){
   $this->postJson(route('projects.assistant.upload',$project),['file'=>UploadedFile::fake()->createWithContent('PRD-'.$i.'.txt','Synthetic product document for rate limit QA.'),'kind'=>'product'])->assertCreated();
  }
  $this->postJson(route('projects.assistant.upload',$project),['file'=>UploadedFile::fake()->createWithContent('blocked.txt','Synthetic document.'),'kind'=>'product'])->assertStatus(429);
  $this->postJson(route('projects.assistant.batches.start',$project),['scope'=>'starter'])->assertAccepted();
 }
}
