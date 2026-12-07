<?php

namespace App\Http\Controllers;

use App\Domain\Projects\VisibleProjects;
use App\Support\WorkspacePresentation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request, VisibleProjects $visibleProjects, WorkspacePresentation $presentation)
    {
        $user = $request->user();
        $isAdmin = $user->hasGlobalRole('admin');
        $query = $visibleProjects->queryForUser($user);
        $counts = (clone $query)->selectRaw('projects.status,COUNT(*) as total')->groupBy('projects.status')->pluck('total', 'status');
        $totalProjects = (clone $query)->count();
        $draftProjects = (int) $counts->get('draft', 0);
        $reviewProjects = (int) $counts->get('submitted', 0) + (int) $counts->get('in_review', 0);
        $revisionProjects = (int) $counts->get('rejected', 0);
        $documentDrafts = DB::table('generated_artifacts')->whereIn('project_id', (clone $query)->select('projects.id'))->where('status', 'draft')->count();
        $projects = (clone $query)->with('profile')->orderByDesc('updated_at')->limit(6)->get();
        $summaries = $presentation->summaries($projects);
        $auditIds = $visibleProjects->forUser($user)->filter(fn ($p) => $user->can('audit', $p))->pluck('id');
        $activities = DB::table('audit_logs as a')->join('projects as p', 'p.id', '=', 'a.project_id')->whereIn('a.project_id', $auditIds)->select('a.action', 'a.created_at', 'p.name as project_name')->orderByDesc('a.id')->limit(5)->get();

        return view('dashboard-admin', compact('user', 'isAdmin', 'totalProjects', 'draftProjects', 'reviewProjects', 'revisionProjects', 'documentDrafts', 'projects', 'summaries', 'activities'));
    }
}
