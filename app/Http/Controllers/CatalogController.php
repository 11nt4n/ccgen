<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function index()
    {
        $manage = Gate::allows('catalog.manage');
        $standards = DB::table('standards')->when(! $manage, fn ($q) => $q->where('status', 'approved'))->orderByDesc('id')->get();
        $ids = $standards->pluck('id');
        return view('catalog.index', [
            'standards' => $standards,
            'sources' => DB::table('cc_sources')->whereIn('standard_id', $ids)->when(! $manage, fn ($q) => $q->where('status', 'approved'))->get()->groupBy('standard_id'),
            'sfr' => DB::table('sfr_components')->whereIn('standard_id', $ids)->when(! $manage, fn ($q) => $q->where('status', 'approved'))->orderBy('identifier')->get()->groupBy('standard_id'),
            'sar' => DB::table('sar_components')->whereIn('standard_id', $ids)->when(! $manage, fn ($q) => $q->where('status', 'approved'))->orderBy('identifier')->get()->groupBy('standard_id'),
            'eals' => DB::table('eal_packages')->whereIn('standard_id', $ids)->when(! $manage, fn ($q) => $q->where('status', 'approved'))->get()->groupBy('standard_id'),
            'manage' => $manage,
        ]);
    }

    public function standard(Request $request)
    {
        Gate::authorize('catalog.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'version' => ['required', 'string', 'max:100'],
            'scheme' => ['nullable', 'string', 'max:100'],
        ]);
        $id = DB::table('standards')->insertGetId($data + ['status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'catalog.standard.created', $id);
        return back()->with('status', 'Versi standar ditambahkan sebagai draf.');
    }

    public function source(Request $request, int $standard)
    {
        Gate::authorize('catalog.manage');
        DB::table('standards')->where('id', $standard)->first() ?: abort(404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source_type' => ['required', Rule::in(['part1', 'part2', 'part3', 'part4', 'part5', 'cem', 'errata', 'other'])],
            'uri' => ['required', 'url:http,https', 'max:2048'],
            'sha256' => ['nullable', 'regex:/\A[a-fA-F0-9]{64}\z/'],
        ]);
        $id = DB::table('cc_sources')->insertGetId($data + ['standard_id' => $standard, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'catalog.source.created', $id);
        return back()->with('status', 'Sumber ditambahkan sebagai draf.');
    }

    public function component(Request $request, int $standard)
    {
        Gate::authorize('catalog.manage');
        DB::table('standards')->where('id', $standard)->first() ?: abort(404);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['sfr', 'sar'])],
            'identifier' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_.\-]+\z/'],
            'title' => ['required', 'string', 'max:255'],
            'cc_source_id' => ['required', Rule::exists('cc_sources', 'id')->where('standard_id', $standard)],
        ]);
        $table = $data['kind'] === 'sfr' ? 'sfr_components' : 'sar_components';
        abort_if(DB::table($table)->where('standard_id', $standard)->where('identifier', $data['identifier'])->exists(), 422, 'Identifier sudah ada.');
        $id = DB::table($table)->insertGetId([
            'standard_id' => $standard, 'cc_source_id' => $data['cc_source_id'],
            'identifier' => strtoupper($data['identifier']), 'title' => $data['title'],
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->audit($request, 'catalog.'.$data['kind'].'.created', $id);
        return back()->with('status', 'Komponen ditambahkan sebagai draf.');
    }

    public function eal(Request $request, int $standard)
    {
        Gate::authorize('catalog.manage');
        DB::table('standards')->where('id', $standard)->first() ?: abort(404);
        $data = $request->validate(['identifier' => ['required', 'regex:/\AEAL[1-7]\z/']]);
        DB::table('eal_packages')->updateOrInsert(['standard_id' => $standard, 'identifier' => $data['identifier']], ['status' => 'draft', 'updated_at' => now(), 'created_at' => now()]);
        $this->audit($request, 'catalog.eal.created', $standard);
        return back()->with('status', 'Paket EAL ditambahkan sebagai draf.');
    }

    public function mapSar(Request $request, int $standard)
    {
        Gate::authorize('catalog.manage');
        $data = $request->validate([
            'eal_package_id' => ['required', Rule::exists('eal_packages', 'id')->where('standard_id', $standard)],
            'sar_component_id' => ['required', Rule::exists('sar_components', 'id')->where('standard_id', $standard)],
        ]);
        DB::table('eal_sar_mappings')->updateOrInsert($data, ['created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'catalog.eal_sar.mapped', $data['eal_package_id']);
        return back()->with('status', 'SAR ditautkan ke EAL.');
    }

    public function approve(Request $request, string $kind, int $id)
    {
        Gate::authorize('catalog.manage');
        $tables = ['standard' => 'standards', 'source' => 'cc_sources', 'sfr' => 'sfr_components', 'sar' => 'sar_components', 'eal' => 'eal_packages'];
        $table = $tables[$kind] ?? abort(404);
        $row = DB::table($table)->where('id', $id)->first() ?: abort(404);
        if ($kind === 'standard') {
            abort_unless(DB::table('cc_sources')->where('standard_id', $id)->where('status', 'approved')->exists(), 422, 'Setujui setidaknya satu sumber dahulu.');
        } elseif ($kind !== 'source') {
            abort_unless(DB::table('standards')->where('id', $row->standard_id)->where('status', 'approved')->exists(), 422, 'Setujui versi standar dahulu.');
        }
        DB::table($table)->where('id', $id)->update(['status' => 'approved', 'updated_at' => now()]);
        $this->audit($request, 'catalog.'.$kind.'.approved', $id);
        return back()->with('status', 'Item katalog disetujui.');
    }

    private function audit(Request $request, string $action, int $id): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id, 'action' => $action,
            'subject_type' => 'catalog', 'subject_id' => $id, 'created_at' => now(),
        ]);
    }
}
