@props(['fields','values','files','editable'=>false])
<div class="ui-stack">
@foreach($fields as $key=>$field)
@php($value=old('values.'.$key,$values[$key]??($field['type']==='table'||$field['type']==='evidence'?[]:'')))
<div class="form-field">
<label>{{ $field['label'] }} @if($field['required'])<span class="field-required">*</span>@else<small>Opsional</small>@endif</label>
@if($field['type']==='table')
<div class="ui-table-wrap" data-assurance-table="{{ $key }}">
@if($editable)<input type="hidden" name="values[{{ $key }}]" value="">@endif
<table class="ui-table structured-input-table"><thead><tr>@foreach($field['columns'] as $label)<th scope="col">{{ $label }}</th>@endforeach @if($editable)<th scope="col">Tindakan</th>@endif</tr></thead><tbody>
@foreach(is_array($value)?$value:[] as $index=>$row)<tr>@foreach($field['columns'] as $column=>$label)<td><textarea name="values[{{ $key }}][{{ $index }}][{{ $column }}]" rows="3" maxlength="10000" aria-label="{{ $label }}" @disabled(!$editable)>{{ $row[$column]??'' }}</textarea></td>@endforeach @if($editable)<td><button type="button" class="ui-link" data-assurance-remove>Hapus</button></td>@endif</tr>@endforeach
</tbody></table>
@if($editable)
<template><tr>@foreach($field['columns'] as $column=>$label)<td><textarea data-cell="{{ $column }}" rows="3" maxlength="10000" aria-label="{{ $label }}"></textarea></td>@endforeach<td><button type="button" class="ui-link" data-assurance-remove>Hapus</button></td></tr></template>
<button type="button" class="ui-button secondary mt-3" data-assurance-add>+ Tambah baris</button>
@endif
</div>
@elseif($field['type']==='evidence')
@if($editable)<input type="hidden" name="values[{{ $key }}]" value="">@endif
@forelse($files as $file)
<div><label><input type="checkbox" name="values[{{ $key }}][]" value="{{ $file->id }}" @checked(in_array($file->id,is_array($value)?$value:[])) @disabled(!$editable)> {{ $file->original_name }} (v{{ $file->version }})</label> <a class="ui-link" href="{{ route('projects.evidence.download',[request()->route('project'),$file->id]) }}">Unduh</a></div>
@empty<p class="ui-muted">Belum ada berkas. Unggah melalui Bukti pendukung, lalu kembali ke komponen ini.</p>@endforelse
@elseif($field['type']==='select')
<select name="values[{{ $key }}]" @disabled(!$editable)><option value="">Belum diisi</option>@foreach($field['options'] as $option=>$label)<option value="{{ $option }}" @selected($value===$option)>{{ $label }}</option>@endforeach</select>
@elseif($field['type']==='date')
<input type="date" name="values[{{ $key }}]" value="{{ $value }}" @disabled(!$editable)>
@else<textarea name="values[{{ $key }}]" rows="4" maxlength="20000" @disabled(!$editable)>{{ $value }}</textarea>
@endif
</div>
@endforeach
</div>
