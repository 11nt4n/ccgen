<?php

namespace App\Http\Controllers;

use App\Domain\Projects\VisibleProjects;
use App\Support\WorkspacePresentation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceController extends Controller
{
    public function projects(Request $request, VisibleProjects $visible, WorkspacePresentation $presentation)
    {
        if ($request->query('tab') === 'documents') {
            return redirect()->route('projects.index');
        }
        $query = $visible->queryForUser($request->user())->with('profile');
        if ($search = mb_substr(trim((string) $request->query('q', '')), 0, 150)) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%')
                ->orWhereHas('profile', fn ($p) => $p->where('toe_name', 'like', '%'.$search.'%')->orWhere('developer_name', 'like', '%'.$search.'%')));
        }
        if (in_array($request->query('status'), ['draft', 'in_progress', 'submitted', 'in_review', 'approved', 'rejected'], true)) {
            $query->where('status', $request->query('status'));
        }
        if (ctype_digit((string) $request->query('eal', ''))) {
            $query->where('eal_package_id', (int) $request->query('eal'));
        }
        $request->query('sort') === 'name' ? $query->orderBy('name') : $query->orderByDesc('updated_at');
        $projects = $query->paginate(12)->withQueryString();

        return view('projects.index', ['projects' => $projects, 'summaries' => $presentation->summaries($projects->getCollection()),
            'ealOptions' => DB::table('eal_packages as e')->join('standards as s', 's.id', '=', 'e.standard_id')->where('e.status', 'approved')->where('s.status', 'approved')->select('e.id', 'e.identifier', 's.version')->orderBy('e.identifier')->get()]);
    }

    public function documents()
    {
        return redirect()->route('projects.index');
    }
    public function updates(Request $request, VisibleProjects $visible)
    {
        $projects = $visible->forUser($request->user())->filter(fn ($p) => $request->user()->can('audit', $p));
        $events = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')->leftJoin('projects as p', 'p.id', '=', 'a.project_id')
            ->whereIn('a.project_id', $projects->pluck('id'))->select('a.*','u.name as actor_name','p.name as project_name')->orderByDesc('a.id')->paginate(30);

        return view('updates.index',compact('events'));
    }
}
