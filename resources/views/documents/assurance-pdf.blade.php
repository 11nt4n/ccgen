<!doctype html><html lang="en"><head><meta charset="utf-8"><style>
@page{margin:40px}body{font-family:DejaVu Sans;font-size:9px;color:#172b45}h1{font-size:20px}h2{font-size:15px}h3{font-size:11px}table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:7px}th,td{border:1px solid #b8c6d8;padding:4px;vertical-align:top;overflow-wrap:break-word}th{background:#e9f2fd}.chapter{page-break-before:always}.value{white-space:pre-wrap;overflow-wrap:break-word}.draft{color:#8b6020}thead{display:table-header-group}
</style></head><body><h1>EAL1 Evaluation Evidence Dossier</h1><h2>{{ $project->name }}</h2><p class="draft">DRAFT — NOT FOR SUBMISSION</p><p>Authoring records and linked evidence; not a certification or independent evaluation verdict.</p><h3>{{ $state['package']['name'] }}</h3><p>{{ $state['package']['type'] }} · {{ $state['package']['st_type'] }}</p>
<h3>Package overview</h3>@foreach($state['package']['overview'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
<h3>Package objectives</h3>@foreach($state['package']['objectives'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
<p>{{ $state['package']['source'] }}</p><p>{{ $state['source'] }}</p>
<table><thead><tr><th>Class</th><th>Component</th><th>Title</th></tr></thead><tbody>@foreach($state['components'] as $id=>$component)<tr><td>{{ $component['class'] }}</td><td>{{ $id }}</td><td>{{ $component['title'] }}</td></tr>@endforeach</tbody></table>
@foreach($state['components'] as $id=>$component)
<section class="chapter"><h2>{{ $id }} — {{ $component['title'] }}</h2><p>{{ $component['reference'] }}</p>
@if($component['st_section'])<h3>Security Target content</h3>
@foreach($component['st_fields'] as $key=>$field)
@if(!isset($field['when'])||($component['st_values'][$field['when'][0]]??null)===$field['when'][1])
@include('documents.assurance-value',['field'=>$field,'value'=>$component['st_values'][$key]??null])
@endif
@endforeach
@endif
@foreach(['developer'=>'Developer evidence','review'=>'Review / independent evaluation records'] as $lane=>$label)<h3>{{ $label }}</h3>
@foreach($component[$lane.'_fields'] as $key=>$field)
@include('documents.assurance-value',['field'=>$field,'value'=>$component['values'][$key]??null])
@endforeach
@endforeach
</section>
@endforeach
</body></html>
