<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceUiTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $user, string $name): Project
    {
        $this->actingAs($user)->post(route('projects.store'), ['name' => $name, 'toe_name' => $name])->assertRedirect();

        return $user->projects()->where('name', $name)->firstOrFail();
    }

    public function test_navigation_and_filters_never_reveal_nonmember_projects(): void
    {
        $this->seed(DatabaseSeeder::class);
        $member = User::factory()->create();
        $other = User::factory()->create();
        $visible = $this->createProject($member, 'Gateway Milik Saya');
        $this->createProject($other, 'Rahasia Milik Orang Lain');
        $this->actingAs($member);
        foreach (['/projects', '/updates'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('Rahasia Milik Orang Lain');
        }
        $this->get('/projects?q=Gateway')->assertOk()->assertSee('Gateway Milik Saya');
        $this->get('/projects?q=TidakCocok')->assertOk()->assertDontSee('Gateway Milik Saya')->assertSee('Tidak ada pengajuan ditemukan');
        foreach (['overview', 'workbench', 'evidence', 'documents', 'ai'] as $page) {
            $this->get('/projects/'.$visible->id.'/'.$page)->assertOk();
        }
        $this->get('/projects/'.$visible->id.'/audit')->assertForbidden();
        $this->get('/projects/create')->assertOk()->assertSee('Ringkasan');
        $this->get('/catalog')->assertOk();
        $this->get('/documents')->assertRedirect(route('projects.index'));
        $this->get('/projects?tab=documents')->assertRedirect(route('projects.index'));
        $this->get('/projects')->assertOk()->assertDontSee('aria-label="Pengelolaan pengajuan ST"', false);
        $this->get(route('projects.overview', $visible))->assertOk()->assertSee('Buka Dokumen &amp; review', false)->assertSee(route('projects.documents.index', $visible), false);
        $this->get(route('projects.documents.index', $visible))->assertOk()->assertSee('Riwayat versi dokumen')->assertSee('Antrean pembuatan');
    }

    public function test_assurance_target_requires_an_approved_package_in_the_selected_standard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $standard = DB::table('standards')->insertGetId(['name' => 'CC', 'version' => 'Uji A', 'status' => 'approved']);
        $other = DB::table('standards')->insertGetId(['name' => 'CC', 'version' => 'Uji B', 'status' => 'approved']);
        $package = DB::table('eal_packages')->insertGetId(['standard_id' => $standard, 'identifier' => 'EAL2', 'status' => 'approved']);
        $draft = DB::table('eal_packages')->insertGetId(['standard_id' => $standard, 'identifier' => 'EAL3', 'status' => 'draft']);
        $base = ['name' => 'Target Test', 'toe_name' => 'TOE Test', 'standard_id' => $standard, 'eal_package_id' => $package];
        $this->actingAs($user)->post(route('projects.store'), $base)->assertRedirect();
        $this->assertDatabaseHas('projects', ['name' => 'Target Test', 'standard_id' => $standard, 'eal_package_id' => $package]);
        $this->assertDatabaseCount('project_requirements', 0);
        $this->post(route('projects.store'), array_replace($base, ['standard_id' => $other]))->assertSessionHasErrors('eal_package_id');
        $this->post(route('projects.store'), array_replace($base, ['eal_package_id' => $draft]))->assertSessionHasErrors('eal_package_id');
        $this->assertDatabaseCount('projects', 1);
        $foreignSfr = DB::table('sfr_components')->insertGetId(['standard_id' => $other, 'identifier' => 'F.TEST.1', 'title' => 'Foreign component', 'status' => 'approved']);
        $project = $user->projects()->firstOrFail();
        $this->post(route('projects.requirements.store', $project), ['sfr_component_id' => $foreignSfr, 'identifier' => 'F.TEST.1'])->assertStatus(422);
    }

    public function test_progress_counts_saved_nonempty_sections_and_escapes_user_input(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $project = $this->createProject($user, '<script>alert(1)</script>');
        $this->post(route('projects.sections.store', $project), ['section_key' => 'introduction', 'body' => 'Fakta produk'])->assertRedirect();
        $this->get('/projects')->assertOk()->assertSee('1/7 bab')->assertSee('14%')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_guest_cannot_open_new_workspace_routes(): void
    {
        foreach (['/projects', '/updates'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }
}
