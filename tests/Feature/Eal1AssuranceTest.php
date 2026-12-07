<?php
namespace Tests\Feature;
use App\Domain\Submissions\Eal1Assurance;
use App\Models\Project;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Eal1AssuranceTest extends TestCase {
 use RefreshDatabase;
 private function submission(string $eal='EAL1'):Project {
  $this->seed();
  $owner=User::factory()->create();
  $form=DB::table('st_form_versions')->where('eal',$eal)->latest('id')->first();
  $package=DB::table('eal_packages')->find($form->eal_package_id);
  $this->actingAs($owner)->post(route('projects.store'),['name'=>'Evidence fixture '.$eal,'toe_name'=>'Synthetic TOE','standard_id'=>$package->standard_id,'eal_package_id'=>$package->id,'editor_mode'=>'structured'])->assertRedirect();
  return Project::where('created_by',$owner->id)->latest('id')->firstOrFail();
 }
 private function reviewer(Project $project):User {
  $reviewer=User::factory()->create();
  $project->members()->attach($reviewer->id,['role_id'=>Role::where('name','reviewer')->value('id')]);
  return $reviewer;
 }
 private function values(array $fields):array {
  $result=[];
  foreach($fields as $key=>$field)$result[$key]=match($field['type']){
   'table'=>[array_fill_keys(array_keys($field['columns']),'Synthetic test evidence '.$key)],
   'evidence'=>[],
   'select'=>array_key_first($field['options']),
   'date'=>'2026-12-03',
   default=>'Synthetic test evidence '.$key,
  };
  return $result;
 }
 public function test_all_thirteen_components_are_accessible_and_seven_supporting_forms_persist_and_export():void {
  $project=$this->submission();
  $service=app(Eal1Assurance::class);
  $state=$service->state($project);
  $this->assertCount(13,$state['components']);
  $stBefore=DB::table('st_section_drafts')->where('project_id',$project->id)->get()->toJson();
  $supporting=0;
  foreach($state['components'] as $id=>$component){
   $this->get(route('projects.assurance.index',[$project,'component'=>$id]))->assertOk()->assertSee($component['title'])->assertDontSee('data-assurance-coverage',false)->assertSee('data-ai-open',false);
   if($component['st_section']){
    $this->get(route('projects.workbench',[$project,'section'=>$component['st_section']]))->assertOk()->assertSee('data-position="'.$component['st_section'].'"',false);
   }else{
    $supporting++;
    $this->postJson(route('projects.assurance.save',[$project,$id]),['lane'=>'developer','revision'=>0,'values'=>$this->values($component['developer_fields'])])->assertOk()->assertJsonPath('revision',1);
    $saved=$service->state($project)['components'][$id];
    $this->assertSame($saved['developer_progress']['total'],$saved['developer_progress']['completed']);
    $this->get(route('projects.assurance.index',[$project,'component'=>$id]))->assertSee('Synthetic test evidence');
   }
  }
  $this->assertSame(7,$supporting);
  $this->assertDatabaseCount('st_assurance_drafts',7);
  $this->assertDatabaseCount('st_assurance_history',7);
  $this->assertSame($stBefore,DB::table('st_section_drafts')->where('project_id',$project->id)->get()->toJson());
  $state=$service->state($project);
  $html=view('documents.assurance-pdf',['project'=>$project,'state'=>$state,'files'=>collect()])->render();
  foreach(array_keys($state['components']) as $id)$this->assertStringContainsString($id,$html);
  $this->assertStringContainsString('Synthetic test evidence configuration_list',$html);
  $this->assertStringStartsWith('%PDF-',$this->get(route('projects.assurance.preview',$project))->assertOk()->getContent());
 }
 public function test_authorship_review_permissions_and_project_isolation_are_enforced():void {
  $project=$this->submission();
  $reviewer=$this->reviewer($project);
  $payload=['lane'=>'review','revision'=>0,'values'=>['review_status'=>'recorded']];
  $this->postJson(route('projects.assurance.save',[$project,'ATE_IND.1']),$payload)->assertForbidden();
  $this->postJson(route('projects.assurance.save',[$project,'ATE_IND.1']),['lane'=>'developer','revision'=>0,'values'=>['review_status'=>'recorded']])->assertUnprocessable();
  $this->actingAs($reviewer)->get(route('projects.assurance.index',$project))->assertOk()->assertDontSee('data-ai-open',false);
  $this->postJson(route('projects.assurance.save',[$project,'ATE_IND.1']),$payload)->assertOk();
  $this->postJson(route('projects.assurance.save',[$project,'ATE_IND.1']),['lane'=>'developer','revision'=>1,'values'=>['test_toe'=>'tamper']])->assertForbidden();
  $this->actingAs(User::factory()->create());
  $this->get(route('projects.assurance.index',$project))->assertForbidden();
  $this->get(route('projects.assurance.preview',$project))->assertForbidden();
  $this->postJson(route('projects.assurance.save',[$project,'ATE_IND.1']),$payload)->assertForbidden();
  $owner=User::findOrFail($project->created_by);
  $project->members()->updateExistingPivot($owner->id,['role_id'=>Role::where('name','admin')->value('id')]);
  $this->actingAs($owner)->postJson(route('projects.assurance.save',[$project,'ATE_IND.1']),array_replace($payload,['revision'=>1]))->assertForbidden();
 }
 public function test_revision_history_partial_saves_and_reviewer_results_are_not_overwritten():void {
  $project=$this->submission();
  $url=route('projects.assurance.save',[$project,'ATE_IND.1']);
  $this->postJson($url,['lane'=>'developer','revision'=>0,'values'=>['test_toe'=>'Preserved TOE']])->assertOk();
  $this->actingAs($this->reviewer($project))->postJson($url,['lane'=>'review','revision'=>1,'values'=>['test_summary'=>'Recorded evaluator observations','review_status'=>'findings']])->assertOk();
  $this->actingAs(User::findOrFail($project->created_by))->postJson($url,['lane'=>'developer','revision'=>1,'values'=>['test_toe'=>'stale']])->assertConflict();
  $this->postJson($url,['lane'=>'developer','revision'=>2,'values'=>['access'=>'Updated instructions']])->assertOk();
  $values=json_decode(DB::table('st_assurance_drafts')->where('project_id',$project->id)->where('component','ATE_IND.1')->value('values'),true);
  $this->assertSame('Preserved TOE',$values['test_toe']);
  $this->assertSame('Recorded evaluator observations',$values['test_summary']);
  $this->assertSame('findings',$values['review_status']);
  $this->assertDatabaseCount('st_assurance_history',3);
  $this->assertDatabaseHas('audit_logs',['project_id'=>$project->id,'action'=>'st.assurance.saved']);
 }
 public function test_private_attachments_cannot_be_linked_across_projects_and_unknown_data_is_rejected():void {
  Storage::fake('private');
  $other=$this->submission();
  $this->post(route('projects.evidence.store',$other),['file'=>UploadedFile::fake()->create('private.pdf',5,'application/pdf')])->assertRedirect();
  $foreign=DB::table('evidence_files')->where('project_id',$other->id)->value('id');
  $project=$this->submission();
  $url=route('projects.assurance.save',[$project,'ADV_FSP.1']);
  $this->postJson($url,['lane'=>'developer','revision'=>0,'values'=>['developer_evidence'=>[$foreign]]])->assertUnprocessable();
  $this->postJson($url,['lane'=>'developer','revision'=>0,'values'=>['interfaces'=>[['injected'=>'invalid']]]])->assertUnprocessable();
  $this->postJson($url,['lane'=>'developer','revision'=>0,'values'=>['unexpected'=>'invalid']])->assertUnprocessable();
  $reviewer=$this->reviewer($project);
  $this->actingAs($reviewer)->post(route('projects.evidence.store',$project),['file'=>UploadedFile::fake()->create('review.pdf',5,'application/pdf')])->assertRedirect();
  $file=DB::table('evidence_files')->where('project_id',$project->id)->first();
  $this->postJson(route('projects.assurance.save',[$project,'AVA_VAN.1']),['lane'=>'review','revision'=>0,'values'=>['review_evidence'=>[$file->id],'reviewer_identity'=>'<script>alert(1)</script>']])->assertOk();
  $this->get(route('projects.assurance.index',[$project,'component'=>'AVA_VAN.1']))->assertOk()->assertSee('&lt;script&gt;',false)->assertDontSee('<script>alert(1)</script>',false);
  $this->get(route('projects.evidence.download',[$project,$file->id]))->assertOk();
  $this->assertDatabaseCount('st_assurance_history',1);
 }
 public function test_owner_can_assign_an_existing_reviewer_without_self_review_or_role_replacement():void {
  $project=$this->submission();
  $owner=User::findOrFail($project->created_by);
  $user=User::factory()->create();
  $url=route('projects.assurance.reviewers',$project);
  $this->post($url,['email'=>$owner->email])->assertSessionHasErrors('email');
  $this->post($url,['email'=>$user->email])->assertRedirect();
  $this->post($url,['email'=>$user->email])->assertRedirect();
  $this->assertDatabaseHas('project_members',['project_id'=>$project->id,'user_id'=>$user->id,'role_id'=>Role::where('name','reviewer')->value('id')]);
  $this->assertSame(1,DB::table('audit_logs')->where('project_id',$project->id)->where('action','st.assurance.reviewer.added')->count());
  $this->actingAs($user)->get(route('projects.assurance.index',$project))->assertOk()->assertSee('Simpan catatan review');
  $this->post($url,['email'=>User::factory()->create()->email])->assertForbidden();
  $this->actingAs(User::factory()->create())->post($url,['email'=>$user->email])->assertForbidden();
  $author=User::factory()->create();
  $project->members()->attach($author->id,['role_id'=>Role::where('name','author')->value('id')]);
  $this->actingAs($owner)->post($url,['email'=>$author->email])->assertSessionHasErrors('email');
  $this->assertDatabaseHas('project_members',['project_id'=>$project->id,'user_id'=>$author->id,'role_id'=>Role::where('name','author')->value('id')]);
 }

 public function test_saving_evidence_repeatedly_does_not_consume_the_pdf_rate_limit():void {
  $project=$this->submission();
  $url=route('projects.assurance.save',[$project,'ALC_CMC.1']);
  for($revision=0;$revision<12;$revision++){
   $this->postJson($url,['lane'=>'developer','revision'=>$revision,'values'=>['unique_reference'=>'TOE-'.$revision]])->assertOk();
  }
  $response=$this->get(route('projects.assurance.preview',$project))->assertOk();
  $this->assertStringStartsWith('%PDF-',$response->getContent());
 }

 public function test_eal1_uses_one_package_tab_and_thirteen_navigation_items_on_both_screens():void {
  $project=$this->submission();
  foreach(['projects.assurance.index','projects.workbench'] as $route){
   $html=$this->get(route($route,$project))->assertOk()->getContent();
   $this->assertSame(13,substr_count($html,'data-eal1-component='));
   if($route==='projects.assurance.index'){
    $this->assertStringNotContainsString('class="project-tabs"',$html);
    $this->assertStringNotContainsString('data-assurance-package',$html);
    $this->assertStringNotContainsString('Tugaskan reviewer pengajuan',$html);
    $this->assertStringNotContainsString('Preview PDF paket evaluasi',$html);
   }else{
    $this->assertSame(1,preg_match('/<nav class="project-tabs".*?<\\/nav>/s',$html,$match));
    $this->assertSame(1,substr_count($match[0],'Paket EAL1'));
    $this->assertStringNotContainsString('Editor ST',$match[0]);
   }
  }
  $this->get(route('projects.overview',$project))->assertOk()->assertSee(route('projects.assurance.index',$project))->assertSee('Lanjutkan paket EAL1');
 }

 public function test_eal2_and_unknown_component_are_rejected_and_empty_table_can_be_cleared():void {
  $project=$this->submission();
  $this->get(route('projects.assurance.index',[$project,'component'=>'ASE_SPD.1']))->assertNotFound();
  $this->get(route('projects.workbench',[$project,'section'=>'injected']))->assertUnprocessable();
  $url=route('projects.assurance.save',[$project,'ALC_CMS.1']);
  $this->postJson($url,['lane'=>'developer','revision'=>0,'values'=>['configuration_list'=>[['id'=>'TOE-1']]]])->assertOk();
  $this->post($url,['lane'=>'developer','revision'=>1,'values'=>['configuration_list'=>'']])->assertRedirect();
  $this->assertSame([],json_decode(DB::table('st_assurance_drafts')->where('project_id',$project->id)->value('values'),true)['configuration_list']);
  $two=$this->submission('EAL2');
  $this->get(route('projects.assurance.index',$two))->assertUnprocessable();
  $this->get(route('projects.assurance.preview',$two))->assertUnprocessable();
 }
}
