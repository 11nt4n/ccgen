<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_create_and_update_own_project_with_toe_profile(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Proyek A', 'toe_name' => 'TOE A', 'scope' => 'Ruang lingkup awal',
        ])->assertRedirect();

        $project = $user->projects()->firstOrFail();
        $this->assertSame('TOE A', $project->profile->toe_name);
        $this->assertSame('author', Role::findOrFail($project->members()->firstOrFail()->pivot->role_id)->name);
        $this->actingAs($user)->put(route('projects.update', $project), [
            'name' => 'Proyek Baru', 'toe_name' => 'TOE Baru', 'scope' => 'Ruang lingkup baru',
        ])->assertRedirect(route('projects.overview', $project));

        $this->assertSame('Proyek Baru', $project->fresh()->name);
        $this->assertSame(2, $project->fresh()->profile->revision);
        $this->assertDatabaseHas('audit_logs', ['project_id' => $project->id, 'action' => 'project.updated']);
    }

    public function test_other_user_cannot_edit_project(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post(route('projects.store'), ['name' => 'Private', 'toe_name' => 'TOE'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();
        $this->actingAs($other)->get(route('projects.edit', $project))->assertForbidden();
        $this->actingAs($other)->put(route('projects.update', $project), ['name' => 'Changed', 'toe_name' => 'Changed'])->assertForbidden();
        $this->actingAs($other)->delete(route('projects.destroy', $project))->assertForbidden();
    }
}
