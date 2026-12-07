<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_evidence_requires_membership_and_integrity(): void
    {
        Storage::fake('private');
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $this->actingAs($owner)->post(route('projects.store'), ['name' => 'A', 'toe_name' => 'TOE A'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();
        $this->post(route('projects.evidence.store', $project), [
            'file' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $file = DB::table('evidence_files')->where('project_id', $project->id)->first();
        $this->assertNotNull($file);
        $this->get(route('projects.evidence.download', [$project, $file->id]))->assertOk();
        $this->actingAs($stranger)->get(route('projects.evidence.download', [$project, $file->id]))->assertForbidden();
        Storage::disk('private')->put($file->path, 'tampered');
        $this->actingAs($owner)->get(route('projects.evidence.download', [$project, $file->id]))->assertStatus(409);
    }
}
