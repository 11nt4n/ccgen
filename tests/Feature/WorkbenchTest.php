<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkbenchTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_build_trace_and_save_section_but_cannot_link_other_project(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post(route('projects.store'), ['name' => 'A', 'toe_name' => 'TOE A'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();
        $this->post(route('projects.statements.store', $project), [
            'kind' => 'problem', 'identifier' => 'T.ACCESS', 'subtype' => 'threat', 'statement' => 'Akses ilegal',
        ])->assertRedirect();
        $this->post(route('projects.statements.store', $project), [
            'kind' => 'objective', 'identifier' => 'O.ACCESS', 'subtype' => 'toe', 'statement' => 'Batasi akses',
        ])->assertRedirect();
        $problem = DB::table('security_problems')->value('id');
        $objective = DB::table('security_objectives')->value('id');
        $this->post(route('projects.trace.store', $project), [
            'link_type' => 'problem_objective', 'source_id' => $problem, 'target_id' => $objective,
        ])->assertRedirect();
        $this->post(route('projects.sections.store', $project), ['section_key' => 'introduction', 'body' => 'Fakta TOE'])->assertRedirect(route('projects.workbench', $project).'#introduction');
        $this->get(route('projects.workbench', $project))->assertOk()->assertSee('T.ACCESS')->assertSee('Fakta TOE');

        $this->actingAs($other)->post(route('projects.store'), ['name' => 'B', 'toe_name' => 'TOE B'])->assertRedirect();
        $otherProject = $other->projects()->firstOrFail();
        $this->post(route('projects.statements.store', $otherProject), [
            'kind' => 'objective', 'identifier' => 'O.OTHER', 'subtype' => 'toe', 'statement' => 'Lain',
        ])->assertRedirect();
        $foreign = DB::table('security_objectives')->where('project_id', $otherProject->id)->value('id');
        $this->actingAs($owner)->post(route('projects.trace.store', $project), [
            'link_type' => 'problem_objective', 'source_id' => $problem, 'target_id' => $foreign,
        ])->assertStatus(422);
    }
}
