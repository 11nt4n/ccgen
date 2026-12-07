<?php

namespace App\Domain\Identity;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectAccess
{
    public function allows(User $user, Project $project, string $permission): bool
    {
        return DB::table('project_members')
            ->join('role_permissions', 'project_members.role_id', '=', 'role_permissions.role_id')
            ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->where('project_members.project_id', $project->getKey())
            ->where('project_members.user_id', $user->getKey())
            ->where('permissions.name', $permission)
            ->exists();
    }
}
