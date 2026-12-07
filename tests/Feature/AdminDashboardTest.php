<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_only_member_projects_and_real_status_counts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create(['name' => 'Admin Penguji']);
        $admin->roles()->attach(Role::where('name', 'admin')->value('id'));
        $owner = User::factory()->create();

        $draft = Project::create(['name' => 'TOE Draf', 'slug' => 'toe-draf', 'created_by' => $owner->id]);
        $review = Project::create(['name' => 'TOE Ditinjau', 'slug' => 'toe-ditinjau', 'status' => 'in_review', 'created_by' => $owner->id]);
        Project::create(['name' => 'TOE Rahasia', 'slug' => 'toe-rahasia', 'created_by' => $owner->id]);
        $adminRole = Role::where('name', 'admin')->value('id');
        $draft->members()->attach($admin->id, ['role_id' => $adminRole]);
        $review->members()->attach($admin->id, ['role_id' => $adminRole]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('2 proyek')
            ->assertSee('TOE Draf')
            ->assertSee('TOE Ditinjau')
            ->assertDontSee('TOE Rahasia');
    }

    public function test_non_admin_keeps_member_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $author = User::factory()->create();

        $this->actingAs($author)->get('/dashboard')
            ->assertOk()
            ->assertSee('Proyek saya')
            ->assertDontSee('Dashboard Admin');
    }
}
