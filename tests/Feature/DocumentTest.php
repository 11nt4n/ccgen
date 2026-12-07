<?php

namespace Tests\Feature;

use App\Jobs\GenerateDraftJob;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_uses_snapshot_and_private_hashed_download(): void
    {
        Storage::fake('private');
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post(route('projects.store'), ['name' => 'Proyek ST', 'toe_name' => 'TOE A'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();
        $this->post(route('projects.documents.generate', $project))->assertRedirect();
        Queue::assertPushed(GenerateDraftJob::class);
        $jobId = (int) DB::table('generation_jobs')->value('id');
        (new GenerateDraftJob($jobId))->handle();
        $artifact = DB::table('generated_artifacts')->where('generation_job_id', $jobId)->first();
        $this->assertNotNull($artifact);
        $this->assertSame('completed', DB::table('generation_jobs')->where('id', $jobId)->value('status'));
        $this->assertSame(7, DB::table('document_sections')->where('generated_artifact_id', $artifact->id)->count());
        $this->get(route('projects.documents.download', [$project, $artifact->id]))->assertOk();
        $this->actingAs($other)->get(route('projects.documents.download', [$project, $artifact->id]))->assertForbidden();
        Storage::disk('private')->put($artifact->path, 'tampered');
        $this->actingAs($owner)->get(route('projects.documents.download', [$project, $artifact->id]))->assertStatus(409);
    }
}
