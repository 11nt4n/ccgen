<?php

namespace App\Http\Controllers;

use App\Jobs\AssistDraftJob;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AiController extends Controller
{
    public function index(Project $project)
    {
        Gate::authorize('view', $project);
        if ($project->st_form_version_id) return redirect()->route('projects.assistant.index', $project);
        return view('projects.ai', [
            'project' => $project,
            'sections' => WorkbenchController::SECTIONS,
            'runs' => DB::table('ai_runs')->where('project_id', $project->id)->orderByDesc('id')->limit(20)->get(),
            'enabled' => (bool) config('services.ai.enabled'),
            'model' => config('services.ai.model'),
        ]);
    }

    public function request(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        abort_if($project->st_form_version_id, 422, 'Integrasi AI ke field terstruktur belum tersedia.');
        if (! config('services.ai.enabled')) return back()->withErrors(['ai' => 'AI lokal belum diaktifkan pada server.']);
        $data = $request->validate(['section_key' => ['required', Rule::in(array_keys(WorkbenchController::SECTIONS))]]);
        $profile = $project->profile;
        $snapshot = [
            'section' => $data['section_key'],
            'toe' => $profile ? ['name' => $profile->toe_name, 'version' => $profile->toe_version, 'scope' => $profile->scope] : null,
            'problems' => DB::table('security_problems')->where('project_id', $project->id)->select('identifier', 'statement')->limit(30)->get()->toArray(),
            'objectives' => DB::table('security_objectives')->where('project_id', $project->id)->select('identifier', 'statement')->limit(30)->get()->toArray(),
            'requirements' => DB::table('project_requirements as r')->join('sfr_components as s', 's.id', '=', 'r.sfr_component_id')
                ->where('r.project_id', $project->id)->select('r.identifier', 'r.rationale', 's.identifier as sfr_identifier', 's.title')->limit(30)->get()->toArray(),
            'functions' => DB::table('toe_functions')->where('project_id', $project->id)->select('identifier', 'statement')->limit(30)->get()->toArray(),
            'sources' => DB::table('cc_sources as c')->join('standards as st', 'st.id', '=', 'c.standard_id')
                ->where('c.status', 'approved')->where('st.status', 'approved')
                ->whereIn('c.standard_id', DB::table('project_requirements as r')->join('sfr_components as s', 's.id', '=', 'r.sfr_component_id')->where('r.project_id', $project->id)->select('s.standard_id'))
                ->select('c.title', 'c.uri', 'st.version')->limit(20)->get()->toArray(),
        ];
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $id = DB::table('ai_runs')->insertGetId([
            'project_id' => $project->id, 'section_key' => $data['section_key'],
            'model' => config('services.ai.model'), 'prompt_version' => 'grounded-v1',
            'input_sha256' => hash('sha256', $json), 'input_snapshot' => $json,
            'cited_sources' => json_encode($snapshot['sources']), 'status' => 'queued',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        AssistDraftJob::dispatch($id);
        DB::table('audit_logs')->insert([
            'project_id' => $project->id, 'actor_id' => $request->user()->id,
            'action' => 'ai.draft.requested', 'subject_type' => 'ai_run', 'subject_id' => $id,
            'created_at' => now(),
        ]);
        return back()->with('status', 'Permintaan bantuan AI masuk antrean.');
    }

    public function apply(Request $request, Project $project, int $run)
    {
        Gate::authorize('update', $project);
        abort_if($project->st_form_version_id, 422, 'Integrasi AI ke field terstruktur belum tersedia.');
        $result = DB::table('ai_runs')->where('project_id', $project->id)->where('id', $run)->where('status', 'completed')->first() ?: abort(404);
        abort_unless(in_array($result->section_key, array_keys(WorkbenchController::SECTIONS), true), 422);
        abort_unless(is_string($result->draft_text) && trim($result->draft_text) !== '', 422);
        DB::transaction(function () use ($request, $project, $result) {
            $definition = DB::table('form_definitions')->whereNull('standard_id')->where('section_key', $result->section_key)->where('version', 1)->first();
            if (! $definition) {
                $id = DB::table('form_definitions')->insertGetId([
                    'section_key' => $result->section_key, 'version' => 1,
                    'schema' => json_encode(['fields' => [['key' => 'body', 'type' => 'text']]]),
                    'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $definition = DB::table('form_definitions')->where('id', $id)->first();
            }
            $answer = DB::table('form_answers')->where('project_id', $project->id)->where('form_definition_id', $definition->id)->first();
            if ($answer) {
                DB::table('form_answers')->where('id', $answer->id)->update(['answers' => json_encode(['body' => $result->draft_text]), 'revision' => $answer->revision + 1, 'updated_at' => now()]);
            } else {
                DB::table('form_answers')->insert(['project_id' => $project->id, 'form_definition_id' => $definition->id, 'answers' => json_encode(['body' => $result->draft_text]), 'revision' => 1, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('audit_logs')->insert([
                'project_id' => $project->id, 'actor_id' => $request->user()->id,
                'action' => 'ai.draft.applied', 'subject_type' => 'ai_run', 'subject_id' => $result->id,
                'created_at' => now(),
            ]);
        });
        return redirect()->route('projects.workbench', $project)->with('status', 'Saran AI dimasukkan ke bab draf. Periksa ulang sebelum review.');
    }
}
