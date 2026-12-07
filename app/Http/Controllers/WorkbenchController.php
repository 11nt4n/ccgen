<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkbenchController extends Controller
{
    public const SECTIONS = [
        'introduction' => '1. Pendahuluan ST',
        'conformance' => '2. Klaim kesesuaian',
        'security_problem' => '3. Definisi masalah keamanan',
        'objectives' => '4. Tujuan keamanan',
        'requirements' => '5. Persyaratan keamanan',
        'specification' => '6. Spesifikasi ringkasan TOE',
        'rationale' => '7. Rasional',
    ];

    public function show(Project $project)
    {
        Gate::authorize('view', $project);
        if ($project->st_form_version_id) return app(StructuredDraftController::class)->show(request(), $project, app(\App\Domain\Submissions\StructuredDraft::class));
        $data = [
            'problems' => DB::table('security_problems')->where('project_id', $project->id)->orderBy('identifier')->get(),
            'objectives' => DB::table('security_objectives')->where('project_id', $project->id)->orderBy('identifier')->get(),
            'requirements' => DB::table('project_requirements as r')->join('sfr_components as s', 's.id', '=', 'r.sfr_component_id')->where('r.project_id', $project->id)->select('r.*', 's.title as sfr_title')->orderBy('r.identifier')->get(),
            'functions' => DB::table('toe_functions')->where('project_id', $project->id)->orderBy('identifier')->get(),
            'links' => DB::table('trace_links')->where('project_id', $project->id)->get(),
            'sfrOptions' => DB::table('sfr_components as s')->join('standards as st', 'st.id', '=', 's.standard_id')->where('s.status', 'approved')->where('st.status', 'approved')->select('s.id', 's.identifier', 's.title', 'st.version')->orderBy('s.identifier')->get(),
            'sections' => self::SECTIONS,
            'answers' => DB::table('form_answers as a')->join('form_definitions as d', 'd.id', '=', 'a.form_definition_id')->where('a.project_id', $project->id)->pluck('a.answers', 'd.section_key')->map(fn ($json) => json_decode($json, true)['body'] ?? ''),
        ];

        return view('projects.workbench', ['project' => $project, ...$data]);
    }

    public function statement(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['problem', 'objective', 'function'])],
            'identifier' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_.\-]+\z/'],
            'statement' => ['required', 'string', 'max:10000'],
            'subtype' => ['nullable', 'string', 'max:30'],
        ]);
        $tables = ['problem' => 'security_problems', 'objective' => 'security_objectives', 'function' => 'toe_functions'];
        $table = $tables[$data['kind']];
        $identifier = strtoupper($data['identifier']);
        if (DB::table($table)->where('project_id', $project->id)->where('identifier', $identifier)->exists()) {
            return back()->withErrors(['identifier' => 'Identifier sudah digunakan dalam proyek ini.'])->withInput();
        }
        $record = [
            'project_id' => $project->id, 'identifier' => $identifier,
            'statement' => $data['statement'], 'status' => 'draft',
            'created_at' => now(), 'updated_at' => now(),
        ];
        if ($data['kind'] === 'problem') {
            abort_unless(in_array($data['subtype'] ?? '', ['threat', 'policy', 'assumption'], true), 422);
            $record['problem_type'] = $data['subtype'];
        } elseif ($data['kind'] === 'objective') {
            abort_unless(in_array($data['subtype'] ?? '', ['toe', 'environment'], true), 422);
            $record['objective_type'] = $data['subtype'];
        }
        $id = DB::table($table)->insertGetId($record);
        $this->audit($request, $project, 'st.'.$data['kind'].'.created', $id);

        return back()->with('status', 'Pernyataan tersimpan.');
    }

    public function requirement(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        $data = $request->validate([
            'sfr_component_id' => ['required', 'integer'],
            'identifier' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_.\-]+\z/'],
            'rationale' => ['nullable', 'string', 'max:10000'],
        ]);
        $sfr = DB::table('sfr_components as s')->join('standards as st', 'st.id', '=', 's.standard_id')
            ->where('s.id', $data['sfr_component_id'])->where('s.status', 'approved')->where('st.status', 'approved')->select('s.*')->first();
        abort_unless($sfr, 422, 'SFR belum disetujui dalam katalog.');
        abort_if($project->standard_id && (int) $project->standard_id !== (int) $sfr->standard_id, 422, 'SFR harus memakai versi standar target proyek.');
        $otherStandard = DB::table('project_requirements as r')->join('sfr_components as s', 's.id', '=', 'r.sfr_component_id')
            ->where('r.project_id', $project->id)->where('s.standard_id', '!=', $sfr->standard_id)->exists();
        abort_if($otherStandard, 422, 'Satu proyek harus memakai satu versi standar.');
        $identifier = strtoupper($data['identifier']);
        if (DB::table('project_requirements')->where('project_id', $project->id)->where('identifier', $identifier)->exists()) {
            return back()->withErrors(['identifier' => 'Identifier persyaratan sudah digunakan.'])->withInput();
        }
        $id = DB::table('project_requirements')->insertGetId([
            'project_id' => $project->id, 'sfr_component_id' => $sfr->id,
            'identifier' => $identifier, 'rationale' => $data['rationale'] ?? null,
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->audit($request, $project, 'st.requirement.created', $id);

        return back()->with('status', 'SFR proyek tersimpan.');
    }

    public function link(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        $data = $request->validate([
            'link_type' => ['required', Rule::in(['problem_objective', 'objective_requirement', 'requirement_function'])],
            'source_id' => ['required', 'integer'], 'target_id' => ['required', 'integer'],
            'rationale' => ['nullable', 'string', 'max:10000'],
        ]);
        [$sourceTable, $sourceColumn, $targetTable, $targetColumn] = match ($data['link_type']) {
            'problem_objective' => ['security_problems', 'source_problem_id', 'security_objectives', 'target_objective_id'],
            'objective_requirement' => ['security_objectives', 'source_objective_id', 'project_requirements', 'target_requirement_id'],
            'requirement_function' => ['project_requirements', 'source_requirement_id', 'toe_functions', 'target_function_id'],
        };
        abort_unless(DB::table($sourceTable)->where('id', $data['source_id'])->where('project_id', $project->id)->exists(), 422, 'Sumber tidak ada di proyek ini.');
        abort_unless(DB::table($targetTable)->where('id', $data['target_id'])->where('project_id', $project->id)->exists(), 422, 'Tujuan tidak ada di proyek ini.');
        $key = ['project_id' => $project->id, 'link_type' => $data['link_type'], $sourceColumn => $data['source_id'], $targetColumn => $data['target_id']];
        if (DB::table('trace_links')->where($key)->exists()) {
            return back()->withErrors(['link_type' => 'Hubungan tersebut sudah ada.']);
        }
        $id = DB::table('trace_links')->insertGetId($key + ['rationale' => $data['rationale'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, $project, 'st.trace.created', $id);

        return back()->with('status', 'Hubungan keterlacakan tersimpan.');
    }

    public function section(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        abort_if($project->st_form_version_id, 422, 'Gunakan endpoint draft terstruktur untuk pengajuan ini.');
        $data = $request->validate([
            'section_key' => ['required', Rule::in(array_keys(self::SECTIONS))],
            'body' => ['required', 'string', 'max:50000'],
        ]);
        DB::transaction(function () use ($request, $project, $data) {
            $definition = DB::table('form_definitions')->whereNull('standard_id')->where('section_key', $data['section_key'])->where('version', 1)->first();
            if (! $definition) {
                $id = DB::table('form_definitions')->insertGetId([
                    'standard_id' => null, 'section_key' => $data['section_key'], 'version' => 1,
                    'schema' => json_encode(['fields' => [['key' => 'body', 'type' => 'text']]]),
                    'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $definition = DB::table('form_definitions')->where('id', $id)->first();
            }
            $answer = DB::table('form_answers')->where('project_id', $project->id)->where('form_definition_id', $definition->id)->first();
            if ($answer) {
                DB::table('form_answers')->where('id', $answer->id)->update(['answers' => json_encode(['body' => $data['body']]), 'revision' => $answer->revision + 1, 'updated_at' => now()]);
            } else {
                DB::table('form_answers')->insert(['project_id' => $project->id, 'form_definition_id' => $definition->id, 'answers' => json_encode(['body' => $data['body']]), 'revision' => 1, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->audit($request, $project, 'st.section.updated', $definition->id);
        });

        return redirect()->to(route('projects.workbench', $project).'#'.$data['section_key'])->with('status', 'Bab draf tersimpan.');
    }

    private function audit(Request $request, Project $project, string $action, int $id): void
    {
        DB::table('audit_logs')->insert([
            'project_id' => $project->id, 'actor_id' => $request->user()->id,
            'action' => $action, 'subject_type' => 'st', 'subject_id' => $id,
            'created_at' => now(),
        ]);
    }
}
