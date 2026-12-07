<?php
namespace Tests\Feature;
use App\Domain\Submissions\LocalAssistant;
use App\Domain\Submissions\StructuredDraft;
use App\Jobs\SuggestStField;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class LocalStAssistantLiveTest extends TestCase {
 use RefreshDatabase;
 public function test_real_local_model_suggests_cited_value_and_applies_after_review(): void {
  if(getenv('CCGEN_LIVE_AI_TEST')!=='1'){$this->markTestSkipped('Opt-in: real local model integration test.');}
  config(['services.ai.enabled'=>true,'services.ai.model'=>'qwen3.5:9b','services.ai.ollama_url'=>getenv('CCGEN_TEST_OLLAMA_URL')?:'http://127.0.0.1:11435']);
  $assistant=app(LocalAssistant::class);$this->assertTrue($assistant->health()['ready']);
  $this->seed();Storage::fake('private');Queue::fake();
  $user=User::factory()->create();$version=DB::table('st_form_versions')->where('eal','EAL2')->latest('id')->first();$package=DB::table('eal_packages')->find($version->eal_package_id);
  $this->actingAs($user)->post(route('projects.store'),['name'=>'Isolated live AI test','toe_name'=>'Live test TOE','standard_id'=>$package->standard_id,'eal_package_id'=>$package->id,'editor_mode'=>'structured'])->assertRedirect();
  $project=Project::where('created_by',$user->id)->latest('id')->firstOrFail();
  $this->post(route('projects.assistant.upload',$project),['kind'=>'product','file'=>UploadedFile::fake()->createWithContent('product.txt',"The product is called Example Vault. Example Vault is a desktop document organizer for a single user. It stores documents in folders and supports searching document titles. No Common Criteria certification is claimed. No encryption capability is documented.")])->assertRedirect();
  $this->post(route('projects.assistant.request',$project),['section'=>'introduction','field'=>'description'])->assertRedirect();
  $run=DB::table('st_ai_suggestions')->where('project_id',$project->id)->first();
  app()->call([new SuggestStField($run->id),'handle']);
  $completed=DB::table('st_ai_suggestions')->find($run->id);
  $this->assertSame('completed',$completed->status);
  $result=json_decode($completed->result,true);$this->assertTrue($result['applicable']);$this->assertNotEmpty($result['citations']);
  $this->assertStringContainsString('Example Vault',$result['value']);
  $this->assertDoesNotMatchRegularExpression('/AES|RSA|EAL[12].*certified/i',$result['value']);
  $this->post(route('projects.assistant.apply',[$project,$run->id]),['revision'=>0,'confirm_review'=>1])->assertRedirect();
  $this->assertSame($result['value'],app(StructuredDraft::class)->state($project)['sections']['introduction']['values']['description']);
  file_put_contents(base_path('.runtime/reports/local-ai-live-result.json'),json_encode(['model'=>$run->model,'result'=>$result,'applied'=>true,'database'=>'isolated SQLite'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 }
}
