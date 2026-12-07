@props(['project'])
<?php
$isEal1=$project->usesEal1Package();
$projectTabs=[
 ['projects.overview','Ringkasan','folder'],
 [$isEal1?'projects.assurance.index':'projects.workbench',$isEal1?'Paket EAL1 · 13 komponen':'Editor ST','edit'],
 ['projects.evidence.index','Bukti pendukung','upload'],
 ['projects.documents.index','Dokumen & review','file'],
 ['projects.ai.index','Bantuan AI','sparkles'],
 ['projects.audit','Jejak audit','clock'],
];
?>
<nav class="project-tabs" aria-label="Navigasi proyek">
@foreach($projectTabs as [$route,$label,$icon])
@if($route!=='projects.audit'||auth()->user()->can('audit',$project))
<a href="{{ ($route==='projects.ai.index'&&$project->st_form_version_id)?route('projects.workbench',[$project,'ai'=>'open']):route($route,$project) }}" class="ui-flex" @if(request()->routeIs($route)||($route==='projects.assurance.index'&&(request()->routeIs('projects.assurance.*')||request()->routeIs('projects.workbench')))||($route==='projects.ai.index'&&request()->routeIs('projects.assistant.*'))||($route==='projects.documents.index'&&request()->routeIs('projects.documents.*'))) aria-current="page" @endif><x-ui.icon :name="$icon"/>{{ $label }}</a>
@endif
@endforeach
</nav>
