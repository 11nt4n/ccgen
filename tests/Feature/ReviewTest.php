<?php

namespace Tests\Feature;

use App\Jobs\GenerateDraftJob;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_and_approval_require_roles_complete_sections_and_distinct_actors(): void
    {
        Storage::fake('private');
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin')->value('id'));
        $reviewer = User::factory()->create();
        $stranger = User::factory()->create();
        $this->actingAs($admin)->post(route('projects.store'), ['name' => 'ST', 'toe_name' => 'TOE'])->assertRedirect();
        $project = $admin->projects()->firstOrFail();
        $project->members()->attach($reviewer->id, ['role_id' => Role::where('name', 'reviewer')->value('id')]);
        $this->post(route('projects.documents.generate', $project))->assertRedirect();
        $jobId = (int) DB::table('generation_jobs')->value('id');
        (new GenerateDraftJob($jobId))->handle();
        $artifact = DB::table('generated_artifacts')->first();
        $section = DB::table('document_sections')->first();

        $this->actingAs($reviewer)->get(route('projects.documents.review', [$project, $artifact->id]))->assertOk()->assertSee('Review draf')->assertSee('Catatan reviewer');
        $this->actingAs($admin)->get(route('projects.documents.index', $project))->assertOk()->assertSee('Draf #'.$artifact->id);
        $this->actingAs($stranger)->get(route('projects.documents.index', $project))->assertForbidden();
        $this->actingAs($stranger)->get(route('projects.documents.review', [$project, $artifact->id]))->assertForbidden();
        $this->actingAs($admin)->post(route('projects.documents.approve', [$project, $artifact->id]))->assertSessionHasErrors('approval');
        $this->actingAs($reviewer)->post(route('projects.documents.review.store', [$project, $artifact->id, $section->id]), ['decision' => 'approved'])->assertRedirect();
        $this->post(route('projects.documents.approve', [$project, $artifact->id]))->assertForbidden();

        DB::table('generation_jobs')->where('id', $jobId)->update(['validation_report' => json_encode(['blockers' => []])]);
        DB::table('document_sections')->where('generated_artifact_id', $artifact->id)->update(['status' => 'reviewed']);
        $this->actingAs($admin)->post(route('projects.documents.approve', [$project, $artifact->id]))->assertRedirect();
        $this->assertDatabaseHas('generated_artifacts', ['id' => $artifact->id, 'status' => 'approved']);
        $this->assertDatabaseHas('audit_logs', ['project_id' => $project->id, 'action' => 'document.approved']);
    }
}
