<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (['eal1-write'=>60,'eal1-pdf'=>10,'eal1-reviewers'=>10,'source-execute'=>3,'ai-upload'=>10,'ai-start'=>6,'ai-apply'=>20,'ai-request'=>6,'ai-suggestion-apply'=>20,'structured-activate'=>20,'structured-save'=>120,'structured-position'=>120,'structured-pdf'=>30] as $name=>$limit) {
            \Illuminate\Support\Facades\RateLimiter::for($name, function (\Illuminate\Http\Request $request) use ($name,$limit) {
                $project=$request->route('project');
                $projectId=$project instanceof Project?$project->id:(string)$project;
                return \Illuminate\Cache\RateLimiting\Limit::perMinute($limit)->by($name.':'.$request->user()->id.':'.$projectId);
            });
        }
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::define('catalog.manage', fn (User $user) => $user->hasGlobalRole('admin'));
    }
}
