<?php

namespace App\Http\Controllers;

use App\Domain\Submissions\StructuredDraft;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ActivateStructuredDraftController extends Controller
{
    public function __invoke(Request $request, Project $project, StructuredDraft $draft)
    {
        Gate::authorize('update', $project);
        $data = $request->validate([
            'form_version_id' => ['required', 'integer', Rule::exists('st_form_versions', 'id')->whereIn('eal', ['EAL1', 'EAL2'])],
            'confirm_activation' => ['required', 'accepted'],
        ]);
        $version = DB::table('st_form_versions as v')->join('eal_packages as e', 'e.id', '=', 'v.eal_package_id')->join('standards as s', 's.id', '=', 'e.standard_id')
            ->where('v.id', $data['form_version_id'])->where('e.status', 'approved')->where('s.status', 'approved')->select('v.*', 'e.standard_id')->first();
        abort_unless($version, 422, 'Konfigurasi EAL belum tersedia untuk digunakan.');
        DB::transaction(function () use ($request, $project, $version, $draft) {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            if ($locked->st_form_version_id) {
                abort_unless((int)$locked->st_form_version_id === (int)$version->id, 409, 'Editor sudah aktif dengan konfigurasi lain. Gunakan perubahan EAL pada profil pengajuan.');
                return;
            }
            $previous = ['standard_id' => $locked->standard_id, 'eal_package_id' => $locked->eal_package_id];
            $locked->st_form_version_id = $version->id;
            $draft->schema($locked); // Validate the immutable configuration before changing the project.
            $locked->standard_id = $version->standard_id;
            $locked->eal_package_id = $version->eal_package_id;
            $locked->save();
            $profile = $locked->profile;
            if (!DB::table('st_section_drafts')->where('project_id', $locked->id)->where('section_key', 'introduction')->exists()) {
                DB::table('st_section_drafts')->insert(['project_id' => $locked->id, 'section_key' => 'introduction', 'revision' => 0, 'values' => json_encode([
                    'st_title' => $locked->name, 'toe_name' => $profile?->toe_name ?? '', 'product_name' => $profile?->toe_name ?? '',
                    'product_version' => $profile?->toe_version ?? '', 'developer' => $profile?->developer_name ?? '',
                ]), 'updated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('audit_logs')->insert(['project_id' => $locked->id, 'actor_id' => $request->user()->id, 'action' => 'st.structured.activated', 'subject_type' => 'st_form_version', 'subject_id' => $version->id, 'metadata' => json_encode(['previous_target' => $previous, 'legacy_data_preserved' => true]), 'created_at' => now()]);
        });
        return redirect()->route($version->eal==='EAL1'?'projects.assurance.index':'projects.workbench', $project)->with('status', 'Editor dinamis aktif. Isian editor lama tetap tersedia sebagai referensi pada halaman ini.');
    }
}