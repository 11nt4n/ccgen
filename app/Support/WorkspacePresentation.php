<?php

namespace App\Support;

use App\Http\Controllers\WorkbenchController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WorkspacePresentation
{
    public function summaries(Collection $projects): array
    {
        if ($projects->isEmpty()) {
            return [];
        }
        $answers = DB::table('form_answers as a')->join('form_definitions as d', 'd.id', '=', 'a.form_definition_id')
            ->whereIn('a.project_id', $projects->pluck('id'))->whereIn('d.section_key', array_keys(WorkbenchController::SECTIONS))
            ->select('a.project_id', 'd.section_key', 'a.answers')->get()->groupBy('project_id');
        $packages = DB::table('eal_packages')->whereIn('id', $projects->pluck('eal_package_id')->filter())->get()->keyBy('id');
        $standards = DB::table('standards')->whereIn('id', $projects->pluck('standard_id')->filter())->get()->keyBy('id');

        return $projects->mapWithKeys(function ($project) use ($answers, $packages, $standards) {
            if ($project->st_form_version_id) {
                $state = app(\App\Domain\Submissions\StructuredDraft::class)->state($project);
                return [$project->id => ['completed' => $state['completed'], 'total' => $state['total'], 'progress' => $state['progress'], 'eal' => $state['schema']['eal'], 'standard' => $state['schema']['reference'], 'unit' => 'field awal']];
            }
            $completed = $answers->get($project->id, collect())->filter(fn ($a) => trim((string) (json_decode($a->answers, true)['body'] ?? '')) !== '')->unique('section_key')->count();
            $standard = $standards->get($project->standard_id);

            return [$project->id => ['completed' => $completed, 'total' => count(WorkbenchController::SECTIONS),
                'progress' => (int) round($completed / count(WorkbenchController::SECTIONS) * 100),
                'eal' => $packages->get($project->eal_package_id)?->identifier,
                'standard' => $standard ? $standard->name.' '.$standard->version : null]];
        })->all();
    }
}
