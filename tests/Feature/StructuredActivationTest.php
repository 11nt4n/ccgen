<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StructuredActivationTest extends TestCase
{
    use RefreshDatabase;

    private function legacy(): array
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('projects.store'), ['name' => 'Existing submission', 'toe_name' => 'Existing TOE', 'toe_version' => '1.0', 'developer_name' => 'Existing developer'])->assertRedirect();
        return [$user, $user->projects()->firstOrFail()];
    }

    public function test_activation_requires_confirmation_and_preserves_legacy_text_as_escaped_reference(): void
    {
        [, $project] = $this->legacy();
        $text = 'Saved old content <script>alert(1)</script>';
        $this->post(route('projects.sections.store', $project), ['section_key' => 'introduction', 'body' => $text])->assertRedirect();
        $version = DB::table('st_form_versions')->where('eal', 'EAL2')->first();
        $url = route('projects.structured.activate', $project);
        $this->get(route('projects.overview', $project))->assertOk()->assertSee('Aktifkan editor')->assertSee($url, false);
        $this->post($url, ['form_version_id' => $version->id])->assertSessionHasErrors('confirm_activation');
        $this->assertNull($project->fresh()->st_form_version_id);
        $this->post($url, ['form_version_id' => $version->id, 'confirm_activation' => 1])->assertRedirect(route('projects.workbench', $project));
        $this->assertSame((int)$version->id, (int)$project->fresh()->st_form_version_id);
        $this->assertDatabaseCount('form_answers', 1);
        $this->assertDatabaseHas('audit_logs', ['project_id' => $project->id, 'action' => 'st.structured.activated']);
        $this->get(route('projects.workbench', $project))->assertOk()->assertSee('Referensi isian editor lama')->assertSee('Saved old content &lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee('Existing TOE');
    }

    public function test_activation_is_idempotent_and_cannot_silently_switch_an_active_eal(): void
    {
        [, $project] = $this->legacy();
        $one = DB::table('st_form_versions')->where('eal', 'EAL1')->first();
        $two = DB::table('st_form_versions')->where('eal', 'EAL2')->first();
        $url = route('projects.structured.activate', $project);
        $payload = ['form_version_id' => $one->id, 'confirm_activation' => 1];
        $this->post($url, $payload)->assertRedirect();
        $this->post($url, $payload)->assertRedirect();
        $this->assertDatabaseCount('st_section_drafts', 1);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'st.structured.activated')->count());
        $this->postJson($url, ['form_version_id' => $two->id, 'confirm_activation' => 1])->assertConflict();
        $this->assertSame((int)$one->id, (int)$project->fresh()->st_form_version_id);
    }

    public function test_nonmember_and_readonly_member_cannot_activate_another_submission(): void
    {
        [, $project] = $this->legacy();
        $outsider = User::factory()->create();
        $payload = ['form_version_id' => DB::table('st_form_versions')->value('id'), 'confirm_activation' => 1];
        $this->actingAs($outsider)->postJson(route('projects.structured.activate', $project), $payload)->assertForbidden();
        $project->members()->attach($outsider->id, ['role_id' => Role::where('name', 'reviewer')->value('id')]);
        $this->get(route('projects.overview', $project))->assertOk()->assertDontSee('data-activate-structured', false);
        $this->postJson(route('projects.structured.activate', $project), $payload)->assertForbidden();
        $this->assertNull($project->fresh()->st_form_version_id);
    }

    public function test_app_submission_flow_requires_a_configured_eal_and_opens_the_dynamic_editor(): void
    {
        [$user] = $this->legacy();
        $this->get(route('projects.create'))->assertOk()->assertSee('name="editor_mode" value="structured"', false);
        $data = ['name' => 'App flow', 'toe_name' => 'New TOE', 'editor_mode' => 'structured'];
        $this->post(route('projects.store'), $data)->assertSessionHasErrors(['standard_id', 'eal_package_id']);
        $version = DB::table('st_form_versions')->where('eal', 'EAL1')->first();
        $package = DB::table('eal_packages')->find($version->eal_package_id);
        $response = $this->post(route('projects.store'), $data + ['standard_id' => $package->standard_id, 'eal_package_id' => $package->id]);
        $new = $user->projects()->latest('projects.id')->firstOrFail();
        $response->assertRedirect(route('projects.assurance.index', $new));
        $this->assertNotNull($new->st_form_version_id);
        $oldStandard = DB::table('standards')->insertGetId(['name' => 'Legacy reference', 'version' => 'Legacy', 'status' => 'approved']);
        $oldPackage = DB::table('eal_packages')->insertGetId(['standard_id' => $oldStandard, 'identifier' => 'EAL1', 'status' => 'approved']);
        $this->post(route('projects.store'), $data + ['standard_id' => $oldStandard, 'eal_package_id' => $oldPackage])->assertSessionHasErrors('eal_package_id');
    }
}