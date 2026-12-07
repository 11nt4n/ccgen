<!doctype html><html lang="en"><head><meta charset="utf-8"><style>
@page{margin:48px 42px 55px}body{font-family:DejaVu Sans;font-size:10px;color:#172b45;line-height:1.5}h1{font-size:26px}h2{font-size:18px}h3{font-size:12px;page-break-after:avoid}header{border-bottom:2px solid #7BADE9;padding-bottom:20px}.cover{page-break-after:always;padding-top:90px}.chapter{page-break-before:always}.value{white-space:pre-wrap;overflow-wrap:break-word;margin-bottom:14px}table{width:100%;border-collapse:collapse;font-size:8px;table-layout:fixed}th,td{border:1px solid #c2c7d1;padding:5px;vertical-align:top;overflow-wrap:break-word}thead{display:table-header-group}th{background:#e9f2fd}.pending{color:#8b6020}.watermark{position:fixed;top:38%;left:3%;font-size:29px;color:#e4e8ee;z-index:-1;transform:rotate(-30deg)}
</style></head><body><div class="watermark">DRAFT — NOT FOR SUBMISSION</div>
<section class="cover"><header><p>PUSAT SERTIFIKASI TKSS</p><h1>Security Target</h1><h2>{{ $state['sections']['introduction']['values']['product_name'] ?? $project->profile?->toe_name ?? $project->name }}</h2><p>{{ $state['schema']['reference'] }} · {{ $state['schema']['eal'] }} · Single-assurance ST</p><p>Document version: {{ $state['sections']['introduction']['values']['document_version'] ?? '[TO BE COMPLETED]' }}</p></header><p class="pending">DRAFT — NOT FOR SUBMISSION</p><p>This preview contains developer-supplied information. Completeness checks do not establish Common Criteria certification or replace evaluator judgement.</p><h3>Pending verification</h3>@foreach($state['blockers'] as $blocker)<p>[REQUIRES EVALUATOR REVIEW]</p>@endforeach</section>
<h2>Contents</h2>@foreach($state['schema']['sections'] as $key=>$section)<p>{{ $loop->iteration }}. {{ $section['title'] }} ({{ $section['component'] }})</p>@endforeach
@foreach($state['schema']['sections'] as $key=>$section)
<section class="chapter"><h2>{{ $loop->iteration }}. {{ $section['title'] }}</h2><p>{{ $section['component'] }} · {{ $section['reference'] }}</p>
@if($key==='conformance')<p>CC:2022 Revision 1 · {{ $state['schema']['eal'] }} · Single-assurance ST</p>@endif
@if($key==='conformance' && isset($state['schema']['assurance_package']))
@php($package=$state['schema']['assurance_package'])
<h3>Target assurance package</h3><p>{{ $package['name'] }} · {{ $package['type'] }} · {{ $package['st_type'] }}</p><p>This describes the evaluation target, not an achieved certification.</p>
<h3>Package overview</h3>@foreach($package['overview'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
<h3>Package objectives</h3>@foreach($package['objectives'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
<p>{{ $package['source'] }}</p>
@endif
@foreach($section['fields'] as $fieldKey=>$field)
@if(!isset($field['when']) || ($state['sections'][$key]['values'][$field['when'][0]] ?? null)===$field['when'][1])
@php($value=$state['sections'][$key]['values'][$fieldKey] ?? null)
<?php
$columns = $field['columns'] ?? [];
if (isset($field['optional_columns'], $field['require_optional_when']) && ($state['sections'][$key]['values'][$field['require_optional_when'][0]] ?? null) !== $field['require_optional_when'][1]) {
 foreach ($field['optional_columns'] as $column) {
  $hasContent = collect(is_array($value) ? $value : [])->contains(fn($row) => trim($row[$column] ?? '') !== '');
  if (!$hasContent) unset($columns[$column]);
 }
}
?>
<h3>{{ ucwords(str_replace('_',' ',$fieldKey)) }}</h3>
@if($field['type']==='table' && is_array($value) && count($value))<table><thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>@foreach($value as $row)<tr>@foreach($columns as $column=>$label)<td>{{ trim($row[$column] ?? '') ?: '[TO BE COMPLETED]' }}</td>@endforeach</tr>@endforeach</tbody></table>
@else<div class="value">{{ is_string($value) && trim($value)!=='' ? (($field['type']==='select' ? ($field['options'][$value] ?? $value) : $value)) : '[TO BE COMPLETED]' }}</div>@endif
@endif
@endforeach
@if($key==='requirements')<h3>Baseline Security Assurance Requirements</h3><p>{{ $state['schema']['baseline_source'] }}</p>@if(isset($state['schema']['assurance_package']))<table><thead><tr><th>Assurance class</th><th>Component</th><th>Title</th></tr></thead><tbody>@foreach($state['schema']['assurance_package']['components'] as $component)<tr><td>{{ $component['class'] }}</td><td>{{ $component['id'] }}</td><td>{{ $component['title'] }}</td></tr>@endforeach</tbody></table>@else<p>{{ implode(', ', $state['schema']['baseline_sars']) }}</p>@endif<p>[REQUIRES EVALUATOR REVIEW] — SFR elements, operations, dependencies and traceability are pending normative validation.</p>@endif
</section>@endforeach
<section class="chapter"><h2>References</h2>@foreach(range(1,5) as $part)<p>Common Criteria CC:2022 Revision 1 — Part {{ $part }}. November 2022.</p>@endforeach</section>
</body></html>