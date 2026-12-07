<?php

namespace App\Policies;

use App\Domain\Identity\ProjectAccess;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function __construct(private ProjectAccess $access) {}

    public function view(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'project.view');
    }

    public function update(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'project.update');
    }

    public function review(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'project.review');
    }

    public function approve(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'project.approve');
    }

    public function audit(User $user, Project $project): bool
    {
        return $this->access->allows($user, $project, 'project.audit');
    }
}
