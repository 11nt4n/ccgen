<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function show(Project $project, int $artifact)
    {
        Gate::authorize('view', $project);
        $file = $this->artifact($project, $artifact);
        $sections = DB::table('document_sections')->where('generated_artifact_id', $file->id)->orderBy('id')->get();
        $reviews = DB::table('reviews')->where('project_id', $project->id)->whereIn('document_section_id', $sections->pluck('id'))->orderByDesc('id')->get()->groupBy('document_section_id');
        $job = DB::table('generation_jobs')->where('id', $file->generation_job_id)->first();
        return view('projects.review', [
            'project' => $project, 'artifact' => $file, 'sections' => $sections,
            'reviews' => $reviews, 'report' => json_decode($job->validation_report ?? '{}', true),
        ]);
    }

    public function review(Request $request, Project $project, int $artifact, int $section)
    {
        Gate::authorize('review', $project);
        $file = $this->artifact($project, $artifact);
        abort_unless($file->status === 'draft', 409, 'Dokumen sudah disetujui.');
        $record = DB::table('document_sections')->where('generated_artifact_id', $file->id)->where('id', $section)->first() ?: abort(404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'changes_requested'])],
            'comment' => ['required_if:decision,changes_requested', 'nullable', 'string', 'max:10000'],
        ]);
        DB::transaction(function () use ($request, $project, $record, $data) {
            DB::table('reviews')->insert([
                'project_id' => $project->id, 'document_section_id' => $record->id,
                'reviewer_id' => $request->user()->id, 'decision' => $data['decision'],
                'comment' => $data['comment'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('document_sections')->where('id', $record->id)->update([
                'status' => $data['decision'] === 'approved' ? 'reviewed' : 'changes_requested', 'updated_at' => now(),
            ]);
            $this->recordAudit($request, $project, 'document.section.reviewed', $record->id);
        });
        return back()->with('status', 'Keputusan review tersimpan.');
    }

    public function approve(Request $request, Project $project, int $artifact)
    {
        Gate::authorize('approve', $project);
        $file = $this->artifact($project, $artifact);
        abort_unless($file->status === 'draft', 409, 'Dokumen sudah disetujui.');
        $job = DB::table('generation_jobs')->where('id', $file->generation_job_id)->firstOrFail();
        $report = json_decode($job->validation_report ?? '{}', true);
        if (! empty($report['blockers'])) {
            return back()->withErrors(['approval' => 'Draf masih memiliki bagian atau hubungan yang belum lengkap.']);
        }
        $pending = DB::table('document_sections')->where('generated_artifact_id', $file->id)->where('status', '!=', 'reviewed')->exists();
        if ($pending) return back()->withErrors(['approval' => 'Semua bab harus disetujui reviewer terlebih dahulu.']);
        $selfReviewed = DB::table('reviews as r')->join('document_sections as s', 's.id', '=', 'r.document_section_id')
            ->where('s.generated_artifact_id', $file->id)->where('r.reviewer_id', $request->user()->id)->exists();
        if ($selfReviewed) return back()->withErrors(['approval' => 'Pemberi persetujuan harus berbeda dari reviewer.']);
        DB::transaction(function () use ($request, $project, $file) {
            DB::table('generated_artifacts')->where('id', $file->id)->update(['status' => 'approved', 'updated_at' => now()]);
            DB::table('projects')->where('id', $project->id)->update(['status' => 'approved', 'updated_at' => now()]);
            DB::table('approval_events')->insert([
                'project_id' => $project->id, 'generated_artifact_id' => $file->id,
                'actor_id' => $request->user()->id, 'decision' => 'approved',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->recordAudit($request, $project, 'document.approved', $file->id);
        });
        return back()->with('status', 'Draf disetujui untuk penggunaan internal.');
    }

    public function audit(Project $project)
    {
        Gate::authorize('audit', $project);
        return view('projects.audit', [
            'project' => $project,
            'events' => DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')
                ->where('a.project_id', $project->id)->select('a.*', 'u.name as actor_name')
                ->orderByDesc('a.id')->paginate(50),
        ]);
    }

    private function artifact(Project $project, int $id): object
    {
        return DB::table('generated_artifacts')->where('project_id', $project->id)->where('id', $id)->first() ?: abort(404);
    }

    private function recordAudit(Request $request, Project $project, string $action, int $id): void
    {
        DB::table('audit_logs')->insert([
            'project_id' => $project->id, 'actor_id' => $request->user()->id,
            'action' => $action, 'subject_type' => 'document', 'subject_id' => $id,
            'created_at' => now(),
        ]);
    }
}
