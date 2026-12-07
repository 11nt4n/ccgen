<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EvidenceController extends Controller
{
    public function index(Project $project)
    {
        Gate::authorize('view', $project);
        return view('projects.evidence', [
            'project' => $project,
            'files' => DB::table('evidence_files')->where('project_id', $project->id)->orderByDesc('id')->get(),
            'links' => DB::table('evidence_links')->where('project_id', $project->id)->get(),
            'problems' => DB::table('security_problems')->where('project_id', $project->id)->get(),
            'objectives' => DB::table('security_objectives')->where('project_id', $project->id)->get(),
            'requirements' => DB::table('project_requirements')->where('project_id', $project->id)->get(),
            'functions' => DB::table('toe_functions')->where('project_id', $project->id)->get(),
        ]);
    }

    public function store(Request $request, Project $project)
    {
        abort_unless(Gate::allows('update', $project) || Gate::allows('review', $project), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240']]);
        $file = $request->file('file');
        $disk = Storage::disk('private');
        $path = $disk->putFile('projects/'.$project->id.'/evidence', $file);
        try {
            $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
            $id = DB::table('evidence_files')->insertGetId([
                'project_id' => $project->id, 'uploaded_by' => $request->user()->id,
                'disk' => 'private', 'path' => $path,
                'original_name' => substr(preg_replace('/[\x00-\x1f\x7f]/', '', $name), 0, 255),
                'mime_type' => $file->getMimeType(), 'size_bytes' => $disk->size($path),
                'sha256' => hash_file('sha256', $disk->path($path)),
                'version' => 1, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit($request, $project, 'evidence.uploaded', $id);
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }
        return back()->with('status', 'Bukti diunggah ke penyimpanan privat.');
    }

    public function download(Project $project, int $evidence)
    {
        Gate::authorize('view', $project);
        $file = DB::table('evidence_files')->where('project_id', $project->id)->where('id', $evidence)->first() ?: abort(404);
        $disk = Storage::disk('private');
        abort_unless($disk->exists($file->path), 404);
        abort_unless(hash_equals($file->sha256, hash_file('sha256', $disk->path($file->path))), 409, 'Integritas berkas tidak cocok.');
        return $disk->download($file->path, $file->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function link(Request $request, Project $project, int $evidence)
    {
        Gate::authorize('update', $project);
        DB::table('evidence_files')->where('project_id', $project->id)->where('id', $evidence)->first() ?: abort(404);
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['problem', 'objective', 'requirement', 'function'])],
            'target_id' => ['required', 'integer'],
        ]);
        [$table, $column] = match ($data['target_type']) {
            'problem' => ['security_problems', 'security_problem_id'],
            'objective' => ['security_objectives', 'security_objective_id'],
            'requirement' => ['project_requirements', 'project_requirement_id'],
            'function' => ['toe_functions', 'toe_function_id'],
        };
        abort_unless(DB::table($table)->where('project_id', $project->id)->where('id', $data['target_id'])->exists(), 422, 'Pernyataan tidak ada dalam proyek ini.');
        $key = ['project_id' => $project->id, 'evidence_file_id' => $evidence, $column => $data['target_id']];
        abort_if(DB::table('evidence_links')->where($key)->exists(), 422, 'Hubungan bukti sudah ada.');
        DB::table('evidence_links')->insert($key + ['created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, $project, 'evidence.linked', $evidence);
        return back()->with('status', 'Bukti dihubungkan.');
    }

    private function audit(Request $request, Project $project, string $action, int $id): void
    {
        DB::table('audit_logs')->insert([
            'project_id' => $project->id, 'actor_id' => $request->user()->id,
            'action' => $action, 'subject_type' => 'evidence', 'subject_id' => $id,
            'created_at' => now(),
        ]);
    }
}
