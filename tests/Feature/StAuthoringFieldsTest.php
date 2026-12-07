<?php
namespace Tests\Feature;
use App\Domain\Submissions\StructuredDraft;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class StAuthoringFieldsTest extends TestCase {
 use RefreshDatabase;
 public function test_authoring_tables_persist_without_unlocking_final(): void {
  $this->seed();
  $user=User::factory()->create();
  foreach(['EAL1','EAL2'] as $eal){
   $version=DB::table('st_form_versions')->where('eal',$eal)->orderByDesc('id')->first();
   $package=DB::table('eal_packages')->find($version->eal_package_id);
   $this->actingAs($user)->post(route('projects.store'),['name'=>'Authoring '.$eal,'toe_name'=>'Test TOE','standard_id'=>$package->standard_id,'eal_package_id'=>$package->id,'editor_mode'=>'structured'])->assertRedirect();
   $project=Project::where('created_by',$user->id)->latest('id')->firstOrFail();
   $this->assertSame($version->id,$project->st_form_version_id);
   $schema=app(StructuredDraft::class)->schema($project);
   foreach(['sfr_components','sfr_elements','sfr_operations','dependencies','sar_statement','additional_sars'] as $key) $this->assertArrayHasKey($key,$schema['sections']['requirements']['fields']);
   $this->assertArrayHasKey($eal==='EAL1'?'direct_coverage':'sfr_objective_matrix',$schema['sections']['requirements']['fields']);
   $this->postJson(route('projects.structured.save',$project),['section'=>'requirements','revision'=>0,'values'=>['sfr_elements'=>[['component'=>'TEST_EXT.1','element'=>'TEST_EXT.1.1','statement'=>'UNIQUE-AUTHORING-TEXT','source'=>'Developer-confirmed test definition']]]])->assertOk();
   $this->get(route('projects.workbench',$project))->assertOk()->assertSee('UNIQUE-AUTHORING-TEXT')->assertSee('sfr_operations')->assertSee('sfr_coverage');
   $this->get(route('projects.structured.preview',$project))->assertOk()->assertHeader('content-type','application/pdf');
   $this->assertFalse(app(StructuredDraft::class)->state($project)['ready']);
  }
 }
}