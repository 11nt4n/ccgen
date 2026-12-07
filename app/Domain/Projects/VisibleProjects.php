<?php

namespace App\Domain\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class VisibleProjects
{
    public function queryForUser(User $user): Builder
    {
        return Project::query()
            ->whereHas('members', fn ($query) => $query->whereKey($user->getKey()));
    }

    public function forUser(User $user): Collection
    {
        return $this->queryForUser($user)
            ->orderBy('name')
            ->get();
    }
}
