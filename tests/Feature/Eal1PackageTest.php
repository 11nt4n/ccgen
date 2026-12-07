<?php
namespace Tests\Feature;
use App\Domain\Submissions\StructuredDraft;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Eal1PackageTest extends TestCase {
 use RefreshDatabase;

 private function submission(string $eal='EAL1'): Project {
  $this->seed();
  $user=User::factory()->create();
  $version=DB::table('st_form_versions')->where('eal',$eal)->orderByDesc('id')->first();
  $package=DB::table('eal_packages')->find($version->eal_package_id);
  $this->actingAs($user)->post(route('projects.store'),[
   'name'=>'Package test '.$eal,'toe_name'=>'Test TOE','standard_id'=>$package->standard_id,
   'eal_package_id'=>$package->id,'editor_mode'=>'structured',
  ])->assertRedirect();
  return Project::where('created_by',$user->id)->latest('id')->firstOrFail();
 }

 public function test_eal1_package_has_exact_table_2_and_limited_st_without_affecting_eal2(): void {
  $project=$this->submission();
  $schema=app(StructuredDraft::class)->schema($project);
  $expected=['ADV_FSP.1','AGD_OPE.1','AGD_PRE.1','ALC_CMC.1','ALC_CMS.1','ASE_CCL.1','ASE_ECD.1','ASE_INT.1','ASE_OBJ.1','ASE_REQ.1','ASE_TSS.1','ATE_IND.1','AVA_VAN.1'];
  $this->assertSame($expected,$schema['baseline_sars']);
  $package=$schema['assurance_package'];
  $this->assertSame($expected,array_column($package['components'],'id'));
  $this->assertSame('Limited ST',$package['st_type']);
  $this->assertSame('Assurance package',$package['type']);
  $this->assertSame('Stated security requirements',$package['components'][9]['title']);
  $this->assertSame('AVA: Vulnerability assessment',$package['components'][12]['class']);
  $this->assertCount(6,$schema['sections']);
  $this->assertArrayNotHasKey('security_problem',$schema['sections']);
  $this->assertArrayNotHasKey('toe',$schema['sections']['objectives']['fields']);
  $this->assertSame('ASE_OBJ.1',$schema['sections']['objectives']['component']);
  $this->assertSame('ASE_REQ.1',$schema['sections']['requirements']['component']);
  $this->assertFalse($schema['sections']['objectives']['fields']['optional_spd']['required']);
  $this->assertSame(['optional_spd','yes'],$schema['sections']['objectives']['fields']['mapping_rationale']['when']);
  $this->get(route('projects.workbench',$project))->assertOk()->assertSee('Limited ST')->assertSee('Labelling of the TOE')->assertSee('Vulnerability survey');
  $state=app(StructuredDraft::class)->state($project);
  $html=view('documents.structured-pdf',compact('project','state'))->render();
  $this->assertStringContainsString('deriving them from threats',$html);
  $this->assertStringContainsString('Independent testing',$html);
  $this->assertStringContainsString('Stated security requirements',$html);
  $this->assertStringStartsWith('%PDF-',$this->get(route('projects.structured.preview',$project))->assertOk()->getContent());

  $two=app(StructuredDraft::class)->schema($this->submission('EAL2'));
  $this->assertSame('cc2022-r1-form-2',$two['version']);
  $this->assertArrayNotHasKey('assurance_package',$two);
  $this->assertCount(19,$two['baseline_sars']);
  $this->assertCount(7,$two['sections']);
 }

 public function test_migration_preserves_authored_values_revisions_history_and_is_idempotent(): void {
  $project=$this->submission();
  $old=DB::table('st_form_versions')->where('eal','EAL1')->where('version','cc2022-r1-form-2')->first();
  $project->update(['st_form_version_id'=>$old->id]);
  $values=['optional_spd'=>'no','environment'=>[['identifier'=>'OE.TEST','statement'=>'Protect TOE','responsible'=>'Operator','basis'=>'Keep authored basis','rationale'=>'Keep authored rationale']]];
  $this->postJson(route('projects.structured.save',$project),['section'=>'objectives','revision'=>0,'values'=>$values])->assertOk();
  $draftBefore=(array)DB::table('st_section_drafts')->where('project_id',$project->id)->first();
  $historyBefore=DB::table('st_draft_history')->where('project_id',$project->id)->get()->toJson();
  $migration=require database_path('migrations/2026_12_03_000010_correct_eal1_package.php');
  $migration->up();
  $this->assertNotSame($old->id,$project->fresh()->st_form_version_id);
  $this->assertSame($draftBefore,(array)DB::table('st_section_drafts')->where('project_id',$project->id)->first());
  $this->assertSame($historyBefore,DB::table('st_draft_history')->where('project_id',$project->id)->get()->toJson());
  $auditCount=DB::table('audit_logs')->where('project_id',$project->id)->where('action','st.form.upgraded')->count();
  $versionCount=DB::table('st_form_versions')->count();
  $migration->up();
  $this->assertSame($versionCount,DB::table('st_form_versions')->count());
  $this->assertSame($auditCount,DB::table('audit_logs')->where('project_id',$project->id)->where('action','st.form.upgraded')->count());
  $this->assertDatabaseHas('st_form_versions',['id'=>$old->id]);
  $state=app(StructuredDraft::class)->state($project->fresh());
  $html=view('documents.structured-pdf',['project'=>$project->fresh(),'state'=>$state])->render();
  $this->assertStringContainsString('Keep authored basis',$html);
  $this->assertStringContainsString('Keep authored rationale',$html);
 }

 public function test_optional_environment_columns_do_not_appear_as_missing_in_limited_st_pdf(): void {
  $project=$this->submission();
  $this->postJson(route('projects.structured.save',$project),['section'=>'objectives','revision'=>0,'values'=>[
   'optional_spd'=>'no','environment'=>[['identifier'=>'OE.TEST','statement'=>'Protect TOE','responsible'=>'Operator']],
  ]])->assertOk();
  $state=app(StructuredDraft::class)->state($project);
  $missing=array_column($state['sections']['objectives']['missing'],'field');
  $this->assertNotContains('environment',$missing);
  $this->assertNotContains('mapping_rationale',$missing);
  $html=view('documents.structured-pdf',compact('project','state'))->render();
  $this->assertStringContainsString('OE.TEST',$html);
  $this->assertStringNotContainsString('<th>Basis</th>',$html);
 }
}
