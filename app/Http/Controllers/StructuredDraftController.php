<?php

namespace App\Http\Controllers;

use App\Domain\Submissions\StructuredDraft;
use App\Models\Project;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StructuredDraftController extends Controller
{
    public function show(Request $request, Project $project, StructuredDraft $draft)
    {
        Gate::authorize('view', $project);
        $state = $draft->state($project);
        $position = DB::table('st_editor_positions')->where('project_id', $project->id)->where('user_id', $request->user()->id)->value('section_key');
        if ($request->has('section')) {
            $selected = $request->query('section');
            abort_unless(is_string($selected) && isset($state['schema']['sections'][$selected]), 422);
            $position = $selected;
        }
        $legacySections = DB::table('form_answers as a')->join('form_definitions as d','d.id','=','a.form_definition_id')->where('a.project_id',$project->id)
            ->select('d.section_key','a.answers')->get()->map(fn($row)=>['title'=>WorkbenchController::SECTIONS[$row->section_key] ?? $row->section_key,'body'=>(string)(json_decode($row->answers,true)['body'] ?? '')])->filter(fn($row)=>trim($row['body'])!=='');
        return view('projects.structured', compact('project', 'state', 'position', 'legacySections'));
    }

    public function save(Request $request, Project $project, StructuredDraft $draft)
    {
        Gate::authorize('update', $project);
        $data = $request->validate(['section' => ['required', 'string', 'max:60'], 'revision' => ['required', 'integer', 'min:0'], 'values' => ['present', 'array']]);
        return response()->json($draft->save($project, $data['section'], $data['values'], $data['revision'], $request->user()->id));
    }

    public function position(Request $request, Project $project, StructuredDraft $draft)
    {
        Gate::authorize('view', $project);
        $schema = $draft->schema($project);
        $data = $request->validate(['section' => ['required', Rule::in(array_keys($schema['sections']))]]);
        DB::table('st_editor_positions')->updateOrInsert(['project_id' => $project->id, 'user_id' => $request->user()->id], ['section_key' => $data['section'], 'created_at' => now(), 'updated_at' => now()]);
        return response()->noContent();
    }

    public function preview(Project $project, StructuredDraft $draft)
    {
        Gate::authorize('view', $project);
        $state = $draft->state($project);
        $identity = [$state, $project->st_form_version_id, $project->name, $project->profile?->toe_name, filemtime(resource_path('views/documents/structured-pdf.blade.php'))];
        $cacheKey = 'st-preview:'.$project->id.':'.hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
        $output = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($project, $state) {
            $options = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'chroot' => public_path(), 'tempDir' => storage_path('framework/cache')]);
            $pdf = new Dompdf($options);
            $pdf->setPaper('A4');
            $pdf->loadHtml(view('documents.structured-pdf', compact('project', 'state'))->render(), 'UTF-8');
            $pdf->render();
            $font = $pdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
            $pdf->getCanvas()->page_text(42, 810, 'DRAFT — NOT FOR SUBMISSION | Page {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.35, 0.35, 0.35]);
            return $pdf->output();
        });
        return response($output)->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'inline; filename="Security_Target_Draft.pdf"');
    }

    public function finalPdf(Project $project, StructuredDraft $draft)
    {
        Gate::authorize('view', $project);
        $state = $draft->state($project);
        // This form version deliberately cannot certify readiness before the full normative engine exists.
        return response()->json(['message' => 'PDF final belum tersedia.', 'blockers' => $state['blockers'], 'missing' => collect($state['sections'])->flatMap(fn ($s) => $s['missing'])->values()], 422);
    }
}