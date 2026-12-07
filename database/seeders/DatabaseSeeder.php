<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $permissions = ['project.view', 'project.update', 'project.review', 'project.approve', 'project.audit'];
        foreach ($permissions as $permission) Permission::firstOrCreate(['name' => $permission]);

        $matrix = [
            'admin' => $permissions,
            'author' => ['project.view', 'project.update'],
            'reviewer' => ['project.view', 'project.review'],
            'approver' => ['project.view', 'project.approve'],
            'auditor' => ['project.view', 'project.audit'],
        ];
        foreach ($matrix as $name => $grants) {
            $role = Role::firstOrCreate(['name' => $name]);
            $role->permissions()->sync(Permission::whereIn('name', $grants)->pluck('id'));
        }

        $password = env('DEMO_SEED_PASSWORD');
        if (! app()->environment('local') || ! is_string($password) || strlen($password) < 12) return;

        $adminEmail = env('DEMO_ADMIN_EMAIL', 'admin@example.test');
        if (! is_string($adminEmail) || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) return;

        DB::transaction(function () use ($password, $adminEmail) {
            $admin = User::firstOrCreate(['email' => $adminEmail], ['name' => 'Demo Admin', 'password' => Hash::make($password)]);
            $author = User::firstOrCreate(['email' => 'author@example.test'], ['name' => 'Demo Author', 'password' => Hash::make($password)]);
            $admin->roles()->syncWithoutDetaching([Role::where('name', 'admin')->value('id')]);
            $project = Project::firstOrCreate(['slug' => 'demo-toe'], ['name' => 'Demo TOE — tanpa klaim keamanan', 'created_by' => $author->id]);
            $project->members()->syncWithoutDetaching([
                $admin->id => ['role_id' => Role::where('name', 'admin')->value('id')],
                $author->id => ['role_id' => Role::where('name', 'author')->value('id')],
            ]);
            $project->profile()->firstOrCreate(['project_id' => $project->id], ['toe_name' => 'Demo TOE']);
        });
    }
}
