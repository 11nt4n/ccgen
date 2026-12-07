<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\WorkspacePresentation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function create()
    {
        return view('projects.form', ['project' => null, ...$this->catalogOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProject($request);
        $project = DB::transaction(function () use ($request, $data) {
            $project = Project::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(8)),
                'created_by' => $request->user()->id,
                'standard_id' => $data['standard_id'] ?? null,
                'eal_package_id' => $data['eal_package_id'] ?? null,
                'st_form_version_id' => $data['st_form_version_id'] ?? null,
            ]);
            $roleName = $request->user()->hasGlobalRole('admin') ? 'admin' : 'author';
            $role = Role::where('name', $roleName)->firstOrFail();
            $project->members()->attach($request->user()->id, ['role_id' => $role->id]);
            $project->profile()->create($this->profileData($data));
            if ($project->st_form_version_id) {
                DB::table('st_section_drafts')->insert(['project_id' => $project->id, 'section_key' => 'introduction', 'revision' => 0, 'values' => json_encode([
                    'st_title' => $data['name'], 'toe_name' => $data['toe_name'], 'product_name' => $data['toe_name'], 'product_version' => $data['toe_version'] ?? '', 'developer' => $data['developer_name'] ?? '',
                ]), 'updated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->audit($project, $request->user(), 'project.created');

            return $project;
        });

        $destination = $project->st_form_version_id ? 'projects.workbench' : 'projects.overview';
        if ($project->st_form_version_id && DB::table('st_form_versions')->where('id',$project->st_form_version_id)->value('eal')==='EAL1') $destination='projects.assurance.index';
        return redirect()->route($destination, $project)->with('status', 'Proyek berhasil dibuat.');
    }

    public function edit(Project $project)
    {
        Gate::authorize('update', $project);

        return view('projects.form', ['project' => $project->load('profile'), ...$this->catalogOptions($project)]);
    }

    public function update(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        $data = $this->validateProject($request);
        DB::transaction(function () use ($request, $project, $data) {
            $project->update(['name' => $data['name'], ...array_intersect_key($data, array_flip(['standard_id', 'eal_package_id', 'st_form_version_id']))]);
            $profile = $project->profile;
            if ($profile) {
                $profile->update($this->profileData($data) + ['revision' => $profile->revision + 1]);
            } else {
                $project->profile()->create($this->profileData($data));
            }
            $this->audit($project, $request->user(), 'project.updated');
        });

        return redirect()->route('projects.overview', $project)->with('status', 'Proyek berhasil diperbarui.');
    }

    public function destroy(Request $request, Project $project)
    {
        abort_unless($project->created_by === $request->user()->id && $request->user()->can('update', $project), 403);
        DB::transaction(function () use ($request, $project) {
            $project->delete();
            $this->audit($project, $request->user(), 'project.archived');
        });

        return redirect()->route('dashboard')->with('status', 'Proyek diarsipkan.');
    }

    private function validateProject(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'toe_name' => ['required', 'string', 'max:150'],
            'toe_version' => ['nullable', 'string', 'max:100'],
            'developer_name' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'scope' => ['nullable', 'string', 'max:10000'],
            'standard_id' => ['nullable', 'required_if:editor_mode,structured', 'required_with:eal_package_id', 'integer', Rule::exists('standards', 'id')->where('status', 'approved')],
            'eal_package_id' => ['nullable', 'required_if:editor_mode,structured', 'integer', Rule::exists('eal_packages', 'id')->where(fn ($q) => $q->where('status', 'approved')->whereIn('identifier', ['EAL1','EAL2'])->where('standard_id', $request->input('standard_id')))],
        ]);
        if ($project = $request->route('project')) {
            if (! empty($data['standard_id']) && DB::table('project_requirements as r')->join('sfr_components as s', 's.id', '=', 'r.sfr_component_id')->where('r.project_id', $project->id)->where('s.standard_id', '!=', $data['standard_id'])->exists()) {
                throw ValidationException::withMessages(['standard_id' => 'Versi standar harus sama dengan SFR yang sudah dipilih pada proyek.']);
            }
        }

        if (!empty($data['eal_package_id'])) {
            $versionId = DB::table('st_form_versions')->where('eal_package_id', $data['eal_package_id'])->orderByDesc('id')->value('id');
            if ($versionId) {
                $current = $request->route('project');
                if ($current && (int)$current->st_form_version_id !== (int)$versionId && !$request->boolean('confirm_eal_change')) {
                    throw ValidationException::withMessages(['eal_package_id' => 'Konfirmasikan perubahan EAL / konfigurasi. Data lama dipertahankan, dan kelengkapan wajib dihitung ulang.']);
                }
                $data['st_form_version_id'] = $versionId;
            } elseif ($request->input('editor_mode') === 'structured' || ($request->route('project'))?->st_form_version_id) {
                throw ValidationException::withMessages(['eal_package_id' => 'Form dinamis hanya mendukung paket CC:2022 Revision 1 EAL1 / EAL2 yang terverifikasi.']);
            }
        } elseif (($request->route('project'))?->st_form_version_id) {
            throw ValidationException::withMessages(['eal_package_id' => 'Target EAL pengajuan dinamis tidak dapat dikosongkan.']);
        }
        return $data;
    }

    private function catalogOptions(?Project $project = null): array
    {
        return [
            'defaultStandardId' => DB::table('eal_packages')->whereIn('id', DB::table('st_form_versions')->select('eal_package_id'))->value('standard_id'),
            'defaultPackageId' => DB::table('st_form_versions')->where('eal', 'EAL1')->value('eal_package_id'),
            'standards' => DB::table('standards')->where('status', 'approved')->where(fn ($q) => $q->whereIn('id', DB::table('eal_packages')->whereIn('id', DB::table('st_form_versions')->select('eal_package_id'))->select('standard_id'))->when($project, fn ($q) => $q->orWhere('id', $project->standard_id)))->orderByDesc('id')->get(),
            'ealOptions' => DB::table('eal_packages as e')->join('standards as s', 's.id', '=', 'e.standard_id')->where('e.status', 'approved')->where(fn ($q) => $q->whereIn('e.id', DB::table('st_form_versions')->select('eal_package_id'))->when($project, fn ($q) => $q->orWhere('e.id', $project->eal_package_id)))->whereIn('e.identifier', ['EAL1','EAL2'])->where('s.status', 'approved')->select('e.*', 's.version')->orderBy('e.identifier')->get(),
        ];
    }

    public function show(Project $project, WorkspacePresentation $presentation)
    {
        Gate::authorize('view', $project);
        $project->load('profile');

        return view('projects.overview', [
            'project' => $project, 'summary' => $presentation->summaries(collect([$project]))[$project->id],
            'structuredVersions' => DB::table('st_form_versions as v')->join('eal_packages as e', 'e.id', '=', 'v.eal_package_id')->join('standards as s', 's.id', '=', 'e.standard_id')->where('e.status', 'approved')->where('s.status', 'approved')->where('v.version', 'cc2022-r1-form-2')->select('v.id', 'v.eal')->orderBy('v.eal')->get(),
            'artifactCount' => DB::table('generated_artifacts')->where('project_id', $project->id)->count(),
            'evidenceCount' => DB::table('evidence_files')->where('project_id', $project->id)->count(),
            'events' => Gate::allows('audit', $project) ? DB::table('audit_logs')->where('project_id', $project->id)->orderByDesc('id')->limit(10)->get() : collect(),
        ]);
    }

    private function profileData(array $data): array
    {
        return [
            'toe_name' => $data['toe_name'],
            'toe_version' => $data['toe_version'] ?? null,
            'developer_name' => $data['developer_name'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'contact_person' => $data['contact_person'] ?? null,
            'scope' => $data['scope'] ?? null,
        ];
    }

    private function audit(Project $project, User $user, string $action): void
    {
        DB::table('audit_logs')->insert([
            'project_id' => $project->id,
            'actor_id' => $user->id,
            'action' => $action,
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'created_at' => now(),
        ]);
    }
}
