<?php

namespace Tests\Feature;

use App\Jobs\AssistDraftJob;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_draft_requires_opt_in_and_explicit_application(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $this->actingAs($owner)->post(route('projects.store'), ['name' => 'Proyek AI', 'toe_name' => 'TOE A'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();

        $this->post(route('projects.ai.request', $project), ['section_key' => 'introduction'])->assertSessionHasErrors('ai');
        $this->assertDatabaseCount('ai_runs', 0);

        config(['services.ai.enabled' => true, 'services.ai.model' => 'test-model']);
        $this->post(route('projects.ai.request', $project), ['section_key' => 'introduction'])->assertRedirect();
        Queue::assertPushed(AssistDraftJob::class);
        $run = DB::table('ai_runs')->first();
        $this->assertSame('queued', $run->status);
        $this->assertDatabaseCount('form_answers', 0);

        Http::fake(['*/api/generate' => Http::response(['response' => json_encode(['draft' => 'Draf TOE yang perlu diperiksa.', 'citations' => ['FAU_GEN.1']])])]);
        (new AssistDraftJob($run->id))->handle();
        $this->assertSame('completed', DB::table('ai_runs')->where('id', $run->id)->value('status'));
        $this->assertSame('[]', DB::table('ai_runs')->where('id', $run->id)->value('cited_sources'));
        $this->assertDatabaseCount('form_answers', 0);

        $this->actingAs($outsider)->get(route('projects.ai.index', $project))->assertForbidden();
        $this->post(route('projects.ai.apply', [$project, $run->id]))->assertForbidden();
        $this->actingAs($owner)->post(route('projects.ai.apply', [$project, $run->id]))->assertRedirect();
        $this->assertDatabaseCount('form_answers', 1);
        $this->assertStringContainsString('Draf TOE', DB::table('form_answers')->value('answers'));
    }
}
