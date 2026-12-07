<?php

namespace Tests\Feature;

use App\Domain\Submissions\StructuredDraft;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StructuredDraftTest extends TestCase
{
    use RefreshDatabase;

    private function submission(string $eal = 'EAL1'): array
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $version = DB::table('st_form_versions')->where('eal', $eal)->first();
        $package = DB::table('eal_packages')->find($version->eal_package_id);
        $this->actingAs($user)->post(route('projects.store'), ['name' => 'ST Test', 'toe_name' => 'TOE Test', 'standard_id' => $package->standard_id, 'eal_package_id' => $package->id])->assertRedirect();
        return [$user, $user->projects()->latest('projects.id')->firstOrFail()];
    }

    public function test_verified_packages_have_distinct_six_and_seven_section_baselines(): void
    {
        [$user, $eal1] = $this->submission();
        [, $eal2] = $this->submission('EAL2');
        $service = app(StructuredDraft::class);
        $one = $service->schema($eal1); $two = $service->schema($eal2);
        $this->assertCount(6, $one['sections']); $this->assertCount(7, $two['sections']);
        $this->assertCount(13, $one['baseline_sars']); $this->assertCount(19, $two['baseline_sars']);
        $this->assertArrayNotHasKey('security_problem', $one['sections']);
        $this->assertSame('ASE_OBJ.1', $one['sections']['objectives']['component']);
        $this->assertSame('ASE_REQ.2', $two['sections']['requirements']['component']);
        $this->actingAs($user)->get(route('projects.workbench', $eal1))->assertOk()->assertSee('data-structured-editor', false)->assertSee('ASE_ECD.1')->assertDontSee('ASE_SPD.1');
        $this->assertDatabaseCount('project_requirements', 0);
    }

    public function test_autosave_is_persistent_and_rejects_stale_revision_without_losing_data(): void
    {
        [$user, $project] = $this->submission();
        $url = route('projects.structured.save', $project);
        $payload = ['section' => 'introduction', 'revision' => 0, 'values' => ['document_id' => 'ST-TEST-001']];
        $this->postJson($url, $payload)->assertOk()->assertJsonPath('sections.introduction.revision', 1);
        $this->postJson($url, $payload + [])->assertStatus(409);
        $this->assertDatabaseCount('st_draft_history', 1);
        $this->post('/logout');
        $this->actingAs($user)->get(route('projects.workbench', $project))->assertOk()->assertSee('ST-TEST-001');
        $this->assertSame('ST-TEST-001', app(StructuredDraft::class)->state($project)['sections']['introduction']['values']['document_id']);
    }

    public function test_conditional_fields_revalidate_and_optional_fields_do_not_inflate_progress(): void
    {
        [, $project] = $this->submission();
        $url = route('projects.structured.save', $project);
        $this->postJson($url, ['section' => 'extended', 'revision' => 0, 'values' => ['has_extended' => 'no']])->assertOk()
            ->assertJsonPath('sections.extended.total', 1)->assertJsonPath('sections.extended.progress', 100)->assertJsonPath('sections.extended.status', 'fields_complete');
        $this->postJson($url, ['section' => 'extended', 'revision' => 1, 'values' => ['has_extended' => 'yes']])->assertOk()
            ->assertJsonPath('sections.extended.total', 3)->assertJsonPath('sections.extended.progress', 33)->assertJsonPath('sections.extended.status', 'incomplete');
        $this->postJson($url, ['section' => 'extended', 'revision' => 2, 'values' => ['has_extended' => '']])->assertOk()->assertJsonPath('sections.extended.progress', 0);
        $this->postJson($url, ['section' => 'introduction', 'revision' => 0, 'values' => ['document_id' => '[TO BE COMPLETED]', 'document_date' => '2026-02-31']])->assertOk();
        $state = app(StructuredDraft::class)->state($project);
        $missing = array_column($state['sections']['introduction']['missing'], 'field');
        $this->assertContains('document_id', $missing); $this->assertContains('document_date', $missing);
        $this->assertNotContains('build_number', $missing); $this->assertNotContains('defined_terms', $missing);
    }

    public function test_nonsequential_sections_and_last_position_are_independent_per_user_and_submission(): void
    {
        [$owner, $one] = $this->submission();
        [$other, $two] = $this->submission('EAL2');
        $this->actingAs($owner)->postJson(route('projects.structured.save', $one), ['section' => 'specification', 'revision' => 0, 'values' => ['functions' => []]])->assertOk();
        $this->postJson(route('projects.structured.position', $one), ['section' => 'requirements'])->assertNoContent();
        $this->get(route('projects.workbench', $one))->assertOk()->assertSee('data-position="requirements"', false);
        $this->postJson(route('projects.structured.save', $one), ['section' => 'security_problem', 'revision' => 0, 'values' => []])->assertStatus(422);
        $this->actingAs($other)->get(route('projects.workbench', $two))->assertOk()->assertDontSee('data-position="requirements"', false);
        $this->assertDatabaseCount('st_editor_positions', 1);
    }

    public function test_unauthorized_users_cannot_read_write_preview_or_download_other_submissions(): void
    {
        [, $project] = $this->submission();
        $outsider = User::factory()->create();
        $this->actingAs($outsider);
        foreach (['projects.workbench', 'projects.structured.preview', 'projects.structured.final'] as $route) $this->get(route($route, $project))->assertForbidden();
        $this->postJson(route('projects.structured.save', $project), ['section' => 'extended', 'revision' => 0, 'values' => []])->assertForbidden();
        $this->postJson(route('projects.structured.position', $project), ['section' => 'introduction'])->assertForbidden();
        $project->members()->attach($outsider->id, ['role_id' => Role::where('name', 'reviewer')->value('id')]);
        $this->get(route('projects.workbench', $project))->assertOk();
        $this->postJson(route('projects.structured.save', $project), ['section' => 'extended', 'revision' => 0, 'values' => []])->assertForbidden();
    }

    public function test_preview_is_real_pdf_but_final_and_legacy_generation_remain_locked(): void
    {
        [, $project] = $this->submission();
        $response = $this->get(route('projects.structured.preview', $project))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->getJson(route('projects.structured.final', $project))->assertStatus(422)->assertJsonStructure(['blockers', 'missing']);
        $this->post(route('projects.documents.generate', $project))->assertStatus(422);
        $this->post(route('projects.sections.store', $project), ['section_key' => 'introduction', 'body' => 'Cannot bypass'])->assertStatus(422);
        $this->get(route('projects.workbench', $project))->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_changing_eal_requires_confirmation_and_preserves_inapplicable_section_values(): void
    {
        [, $project] = $this->submission('EAL2');
        $this->postJson(route('projects.structured.save', $project), ['section' => 'security_problem', 'revision' => 0, 'values' => ['threat_reason' => 'Stored evidence of developer statement']])->assertOk();
        $version = DB::table('st_form_versions')->where('eal', 'EAL1')->orderByDesc('id')->first();
        $data = ['name' => 'Updated ST', 'toe_name' => 'TOE Test', 'standard_id' => $project->standard_id, 'eal_package_id' => $version->eal_package_id];
        $this->put(route('projects.update', $project), $data)->assertSessionHasErrors('eal_package_id');
        $this->put(route('projects.update', $project), $data + ['confirm_eal_change' => 1])->assertRedirect();
        $project->refresh();
        $this->assertSame((int)$version->id, (int)$project->st_form_version_id);
        $this->assertDatabaseHas('st_section_drafts', ['project_id' => $project->id, 'section_key' => 'security_problem', 'revision' => 1]);
        $this->assertArrayNotHasKey('security_problem', app(StructuredDraft::class)->state($project)['sections']);
    }

    public function test_unrecognized_or_oversized_fields_and_invalid_selects_are_rejected(): void
    {
        [, $project] = $this->submission();
        $url = route('projects.structured.save', $project);
        foreach ([['fake' => 'value'], ['has_extended' => 'fake']] as $values) $this->postJson($url, ['section' => 'extended', 'revision' => 0, 'values' => $values])->assertUnprocessable();
        $this->postJson($url, ['section' => 'extended', 'revision' => 0, 'values' => ['definitions' => array_fill(0, 101, [])]])->assertUnprocessable();
        $this->assertDatabaseCount('st_draft_history', 0);
    }

    public function test_preview_cache_reuses_unchanged_draft_and_invalidates_after_edit_without_bypassing_access(): void
    {
        [$user, $project] = $this->submission();
        \Illuminate\Support\Facades\Cache::flush();
        $renders = 0;
        \Illuminate\Support\Facades\View::composer('documents.structured-pdf', function () use (&$renders) { $renders++; });
        $url = route('projects.structured.preview', $project);
        $first = $this->get($url)->assertOk();
        $second = $this->get($url)->assertOk();
        $this->assertSame($first->getContent(), $second->getContent());
        $this->assertSame(1, $renders);
        app(StructuredDraft::class)->save($project, 'introduction', ['document_id' => 'UPDATED-CACHE-TEST'], 0, $user->id);
        $this->get($url)->assertOk();
        $this->assertSame(2, $renders);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->assertSame(2, $renders);
    }
}