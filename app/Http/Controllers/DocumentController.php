<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateDraftJob;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Project $project)
    {
        Gate::authorize('view', $project);
        return view('projects.documents', [
            'project' => $project,
            'jobs' => DB::table('generation_jobs')->where('project_id', $project->id)->orderByDesc('id')->limit(20)->get(),
            'artifacts' => DB::table('generated_artifacts')->where('project_id', $project->id)->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    public function generate(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        abort_if($project->st_form_version_id, 422, 'Untuk form dinamis gunakan draft PDF pada editor. DOCX lama tidak mendukung schema baru.');
        $profile = $project->profile;
        $sections = DB::table('form_answers as a')->join('form_definitions as d', 'd.id', '=', 'a.form_definition_id')
            ->where('a.project_id', $project->id)->pluck('a.answers', 'd.section_key')->map(fn ($json) => json_decode($json, true)['body'] ?? '')->all();
        $snapshot = [
            'project' => ['name' => $project->name, 'slug' => $project->slug],
            'toe' => $profile ? [
                'name' => $profile->toe_name, 'version' => $profile->toe_version,
                'developer' => $profile->developer_name, 'scope' => $profile->scope,
                'revision' => $profile->revision,
            ] : null,
            'problems' => DB::table('security_problems')->where('project_id', $project->id)->orderBy('identifier')->get()->toArray(),
            'objectives' => DB::table('security_objectives')->where('project_id', $project->id)->orderBy('identifier')->get()->toArray(),
            'requirements' => DB::table('project_requirements as r')->join('sfr_components as s', 's.id', '=', 'r.sfr_component_id')
                ->join('standards as st', 'st.id', '=', 's.standard_id')
                ->where('r.project_id', $project->id)->select('r.identifier', 'r.rationale', 's.identifier as sfr_identifier', 's.title as sfr_title', 'st.name as standard', 'st.version')->orderBy('r.identifier')->get()->toArray(),
            'functions' => DB::table('toe_functions')->where('project_id', $project->id)->orderBy('identifier')->get()->toArray(),
            'trace_links' => DB::table('trace_links')->where('project_id', $project->id)->get()->toArray(),
            'sections' => $sections,
        ];
        $blockers = [];
        if (! $profile) $blockers[] = 'Profil TOE belum diisi.';
        foreach (WorkbenchController::SECTIONS as $key => $label) {
            if (trim($sections[$key] ?? '') === '') $blockers[] = $label.' belum diisi.';
        }
        foreach (['problems', 'objectives', 'requirements', 'functions'] as $key) {
            if (! count($snapshot[$key])) $blockers[] = 'Daftar '.$key.' masih kosong.';
        }
        if (! count($snapshot['trace_links'])) $blockers[] = 'Hubungan keterlacakan masih kosong.';
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $id = DB::table('generation_jobs')->insertGetId([
            'project_id' => $project->id, 'requested_by' => $request->user()->id,
            'status' => 'queued', 'input_snapshot' => $json,
            'input_sha256' => hash('sha256', $json),
            'validation_report' => json_encode(['blockers' => $blockers]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        GenerateDraftJob::dispatch($id);
        DB::table('audit_logs')->insert([
            'project_id' => $project->id, 'actor_id' => $request->user()->id,
            'action' => 'document.requested', 'subject_type' => 'generation_job', 'subject_id' => $id,
            'created_at' => now(),
        ]);
        return redirect()->route('projects.documents.index', $project)->with('status', 'Pembuatan draf dimasukkan ke antrean.');
    }

    public function download(Project $project, int $artifact)
    {
        Gate::authorize('view', $project);
        $file = DB::table('generated_artifacts')->where('project_id', $project->id)->where('id', $artifact)->first() ?: abort(404);
        $disk = Storage::disk('private');
        abort_unless($disk->exists($file->path), 404);
        abort_unless(hash_equals($file->sha256, hash_file('sha256', $disk->path($file->path))), 409, 'Integritas dokumen tidak cocok.');
        return $disk->download($file->path, 'ST-'.$project->slug.'-'.$file->id.'.'.$file->format, ['X-Content-Type-Options' => 'nosniff']);
    }
}
