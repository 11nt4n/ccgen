<x-layouts.app title="Pengajuan ST">
<div class="page-heading"><div><p class="ui-caption">Workspace sertifikasi</p><h1>Daftar Pengajuan Security Target</h1><p>Pantau kelengkapan dokumen Common Criteria dan lanjutkan penyusunan pengajuan Anda.</p></div><a class="ui-button" href="{{ route('projects.create') }}"><x-ui.icon name="plus"/> Buat Pengajuan</a></div>

<form class="filter-panel" method="get" action="{{ route('projects.index') }}" role="search">
<div class="search-field"><x-ui.icon name="search"/><label class="sr-only" for="project-search">Cari pengajuan</label><input id="project-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk, proyek, atau instansi pemohon..."></div>
<div class="filter-controls"><label><span class="sr-only">Status pengajuan</span><select name="status" aria-label="Status pengajuan"><option value="">Semua status</option>@foreach(['draft'=>'Draf','in_progress'=>'Dalam penyusunan','submitted'=>'Diajukan','in_review'=>'Menunggu review','rejected'=>'Perlu perbaikan','approved'=>'Disetujui internal'] as $code=>$label)<option value="{{ $code }}" @selected(request('status')===$code)>{{ $label }}</option>@endforeach</select></label>
<label><span class="sr-only">Target EAL</span><select name="eal" aria-label="Target EAL"><option value="">Semua target EAL</option>@foreach($ealOptions as $option)<option value="{{ $option->id }}" @selected((string)request('eal')===(string)$option->id)>{{ $option->identifier }} · {{ $option->version }}</option>@endforeach</select></label>
<label><span class="sr-only">Urutan</span><select name="sort" aria-label="Urutan"><option value="updated">Pembaruan terakhir</option><option value="name" @selected(request('sort')==='name')>Nama proyek</option></select></label><button class="ui-button secondary" type="submit">Terapkan filter</button>@if(request()->anyFilled(['q','status','eal','sort']))<a class="ui-link text-xs" href="{{ route('projects.index') }}">Reset</a>@endif</div>
</form>
<div class="section-heading"><p class="text-xs ui-muted m-0">{{ $projects->total() }} pengajuan ditemukan</p><span class="ui-count">Progres kelengkapan dokumen</span></div>
<div class="ui-table-wrap submission-table-wrap">
<table class="ui-table submission-table">
<caption class="sr-only">Daftar pengajuan Security Target beserta pemohon, target, status dan progres</caption>
<thead><tr><th scope="col">Produk / pengajuan</th><th scope="col">Pemohon / pengembang</th><th scope="col">Standar / target EAL</th><th scope="col">Status pengajuan</th><th scope="col">Kelengkapan dokumen</th><th scope="col">Pembaruan terakhir</th><th scope="col">Tindakan</th></tr></thead>
<tbody>
@forelse($projects as $project)
@php($summary=$summaries[$project->id])
<tr>
<th scope="row"><a class="ui-link" href="{{ route('projects.overview',$project) }}">{{ $project->profile?->toe_name ?? $project->name }}</a><small>{{ $project->name }}</small><small>ST-{{ str_pad((string)$project->id,4,'0',STR_PAD_LEFT) }} @if($project->profile?->toe_version) · v{{ $project->profile->toe_version }} @endif</small></th>
<td>{{ $project->profile?->developer_name ?: 'Belum diisi' }}</td>
<td><span class="eal-tag">{{ $summary['eal'] ?? 'Belum dipilih' }}</span><small>{{ $summary['standard'] ?? 'Standar belum dipilih' }}</small></td>
<td><x-ui.status :status="$project->status"/></td>
<td><div class="project-progress-label"><span>{{ $summary['completed'] }}/{{ $summary['total'] }} {{ $summary['unit'] ?? 'bab' }}</span><strong>{{ $summary['progress'] }}%</strong></div><div class="progress-track" role="progressbar" aria-label="Kelengkapan bab {{ $project->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $summary['progress'] }}"><span style="width:{{ $summary['progress'] }}%"></span></div></td>
<td><time datetime="{{ $project->updated_at->toIso8601String() }}">{{ $project->updated_at->format('d/m/Y') }}</time><small>{{ $project->updated_at->format('H:i') }}</small></td>
<td><div class="submission-actions"><a class="ui-button secondary" href="{{ route('projects.overview',$project) }}">Detail</a>@can('update',$project)<a class="ui-link" href="{{ route($project->usesEal1Package()?'projects.assurance.index':'projects.workbench',$project) }}">{{ $project->usesEal1Package()?'Lanjutkan paket EAL1':'Lanjutkan Editor' }}</a>@endcan</div></td>
</tr>
@empty
<tr><td colspan="7"><x-ui.empty title="Tidak ada pengajuan ditemukan" description="Coba ubah filter pencarian atau buat pengajuan baru."><a href="{{ route('projects.create') }}" class="ui-button">Buat Pengajuan</a></x-ui.empty></td></tr>
@endforelse
</tbody></table></div>
<div class="mt-6">{{ $projects->links() }}</div>
</x-layouts.app>