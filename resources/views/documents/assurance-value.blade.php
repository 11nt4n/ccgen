<h3>{{ $field['label'] }}</h3>
@if($field['type']==='table' && is_array($value) && count($value))
<table><thead><tr>@foreach($field['columns'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>@foreach($value as $row)<tr>@foreach($field['columns'] as $column=>$label)<td>{{ $row[$column]??'[TO BE COMPLETED]' }}</td>@endforeach</tr>@endforeach</tbody></table>
@elseif($field['type']==='evidence')
@forelse(is_array($value)?$value:[] as $id)
@if(isset($files[$id]))<p>{{ $files[$id]->original_name }} · version {{ $files[$id]->version }} · SHA-256: {{ $files[$id]->sha256 }}</p>@else<p>[EVIDENCE UNAVAILABLE]</p>@endif
@empty<p>[NO EVIDENCE LINKED]</p>@endforelse
@else<div class="value">{{ is_string($value)&&trim($value)!==''?($field['type']==='select'?($field['options'][$value]??$value):$value):'[TO BE COMPLETED]' }}</div>
@endif
