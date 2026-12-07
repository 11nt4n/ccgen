<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_member_receives_403_for_other_project(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = Project::create(['name' => 'Private TOE', 'slug' => 'private-toe', 'created_by' => $owner->id]);
        $project->members()->attach($owner->id, ['role_id' => Role::where('name', 'author')->value('id')]);

        $this->actingAs($stranger)->get(route('projects.overview', $project))->assertForbidden()->assertDontSee('Private TOE');
        $this->actingAs($stranger)->get('/dashboard')->assertOk()->assertDontSee('Private TOE');
    }

    public function test_author_can_view_but_cannot_approve(): void
    {
        $this->seed(DatabaseSeeder::class);
        $author = User::factory()->create();
        $project = Project::create(['name' => 'Author TOE', 'slug' => 'author-toe', 'created_by' => $author->id]);
        $project->members()->attach($author->id, ['role_id' => Role::where('name', 'author')->value('id')]);

        $this->actingAs($author)->get(route('projects.overview', $project))->assertOk();
        $this->assertTrue($author->can('update', $project));
        $this->assertFalse($author->can('approve', $project));
    }

    public function test_global_admin_has_no_implicit_cross_project_access(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin')->value('id'));
        $owner = User::factory()->create();
        $project = Project::create(['name' => 'Isolated TOE', 'slug' => 'isolated-toe', 'created_by' => $owner->id]);

        $this->actingAs($admin)->get(route('projects.overview', $project))->assertForbidden();
    }
}
