<?php

namespace App\Livewire;

use App\Domain\Projects\VisibleProjects;
use App\Support\WorkspacePresentation;
use Livewire\Component;

class ProjectsIndex extends Component
{
    public function render()
    {
        $projects = app(VisibleProjects::class)->queryForUser(auth()->user())->with('profile')->orderByDesc('updated_at')->get();
        $summaries = app(WorkspacePresentation::class)->summaries($projects);

        return view('livewire.projects-index', compact('projects', 'summaries'));
    }
}
