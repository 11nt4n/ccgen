@props(['project','summary'])
<article class="project-card">
<div class="project-card-body">
 <div class="project-card-top"><x-ui.status :status="$project->status"/><span class="eal-tag">{{ $summary['eal'] ?? 'Target EAL belum dipilih' }}</span></div>
 <h3><a href="{{ route('projects.overview',$project) }}">{{ $project->profile?->toe_name ?? $project->name }}</a></h3>
 <p>{{ $project->profile?->developer_name ?: 'Pengembang belum diisi' }} @if($project->profile?->toe_version) · v{{ $project->profile->toe_version }} @endif</p>
 <div class="ui-flex"><span class="project-card-icon"><x-ui.icon name="file"/></span><div><strong class="text-xs">{{ $project->name }}</strong><small class="block ui-muted">ST-{{ str_pad((string)$project->id,4,'0',STR_PAD_LEFT) }}</small></div></div>
 <div class="project-progress-label"><span>Kelengkapan dokumen</span><strong>{{ $summary['completed'] }}/{{ $summary['total'] }} {{ $summary['unit'] ?? 'bab' }} · {{ $summary['progress'] }}%</strong></div>
 <div class="progress-track" role="progressbar" aria-label="Kelengkapan bab {{ $project->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $summary['progress'] }}"><span style="width:{{ $summary['progress'] }}%"></span></div>
</div>
<div class="project-card-bottom"><span>{{ $project->updated_at->diffForHumans() }}</span><div class="ui-actions"><a class="ui-link" href="{{ route('projects.overview',$project) }}">Detail</a>@can('update',$project)<a class="ui-link" href="{{ route($project->usesEal1Package()?'projects.assurance.index':'projects.workbench',$project) }}">Lanjutkan <span aria-hidden="true">→</span></a>@endcan</div></div>
</article>