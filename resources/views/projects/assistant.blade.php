<x-layouts.app title="Asisten ST lokal">
<div class="ui-content">
<div class="ui-between mb-5"><div><p class="ui-caption">OLLAMA LOKAL</p><h1>Bantu isi Security Target</h1><p class="ui-muted">Dokumen produk → kutipan → usulan per field → pemeriksaan Anda.</p></div><a class="ui-button secondary" href="{{ route('projects.workbench',$project) }}">Kembali ke editor ST</a></div>
<x-ui.project-tabs :project="$project"/>
@if(session('status'))<p class="ui-notice" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<p class="ui-notice warning" role="alert">{{ $errors->first() }}</p>@endif
<div class="ui-notice {{ $health['ready']?'':'warning' }}">{{ $health['message'] }}</div>
<p class="ui-muted">Unggah ZIP source code / PRD / arsitektur / panduan produk yang dievaluasi. PRD aplikasi ccgen hanya menjelaskan generator. Persyaratan yang masih berupa rencana belum membuktikan implementasi. Jangan memakai klaim produk lain.</p>
<div class="ui-card mb-5"><h2>1. Dokumen sumber privat</h2>
@can('update',$project)<form method="post" enctype="multipart/form-data" action="{{ route('projects.assistant.upload',$project) }}" class="ui-stack">@csrf
<div class="form-field"><label for="ai-kind">Jenis sumber</label><select id="ai-kind" name="kind"><option value="product">Dokumentasi produk TOE</option><option value="standard">Standar CC / PP — referensi persyaratan</option></select></div>
<div class="form-field"><label for="ai-file">ZIP source code, PDF, DOCX atau TXT UTF-8 · maksimal 20 MB</label><input id="ai-file" name="file" type="file" accept=".zip,.pdf,.docx,.txt" required></div>
<button class="ui-button" type="submit">Unggah &amp; baca dokumen</button>
</form>@endcan
<p class="ui-muted text-xs">Maksimum 20 dokumen aktif. PDF scan memerlukan OCR. Sumber dan kutipan hanya dapat dibuka anggota pengajuan ini.</p>
<div class="ui-table-wrap"><table class="ui-table"><thead><tr><th>Dokumen</th><th>Jenis</th><th>Kutipan</th><th>Tindakan</th></tr></thead><tbody>
@forelse($documents as $document)<tr><td>{{ $document->name }}<small class="block">{{ $document->extraction_notice }}</small></td><td>{{ $document->kind==='product'?'Produk':'Standar' }}</td><td>{{ $document->chunk_count }}</td><td><a class="ui-link" href="{{ route('projects.assistant.source',[$project,$document->id]) }}">Periksa teks</a> · <a class="ui-link" href="{{ route('projects.assistant.download',[$project,$document->id]) }}">Unduh</a>@can('update',$project)<form method="post" action="{{ route('projects.assistant.remove',[$project,$document->id]) }}">@csrf @method('DELETE')<button class="ui-link" type="submit">Nonaktifkan sumber</button></form>@endcan</td></tr>
@empty<tr><td colspan="4">Belum ada dokumen sumber.</td></tr>@endforelse</tbody></table></div></div>
@can('update',$project)
<div class="ui-card mb-5"><h2>2. Pilih field yang dibantu</h2>
<form method="post" action="{{ route('projects.assistant.request',$project) }}" data-ai-request class="ui-stack">@csrf
<div class="form-field"><label for="ai-section">Bagian ST</label><select name="section" id="ai-section">@foreach($state['schema']['sections'] as $key=>$section)<option value="{{ $key }}" @selected(request('section')===$key)>{{ $section['title'] }}</option>@endforeach</select></div>
<div class="form-field"><label for="ai-field">Field</label><select name="field" id="ai-field">@foreach($state['schema']['sections'] as $key=>$section)@foreach($section['fields'] as $fieldKey=>$field)<option value="{{ $fieldKey }}" data-section="{{ $key }}" @selected(request('field')===$fieldKey)>{{ $field['label'] }}</option>@endforeach @endforeach</select></div>
<p class="ui-muted text-sm">Model mengambil kutipan relevan, bukan seluruh dokumen. Periksa sumber sebelum menyetujui. Satu permintaan aktif per pengajuan; waktu proses bergantung perangkat.</p>
<button class="ui-button" @disabled(!$health['ready']||$documents->where('kind','product')->isEmpty())>Buat usulan dari dokumen</button>
</form></div>@endcan
<section class="ui-card"><div class="ui-between"><h2>3. Review usulan</h2><a class="ui-button secondary" href="{{ request()->fullUrl() }}">Perbarui status</a></div>
<div data-ai-runs @if($runs->contains(fn($r)=>in_array($r->status,['queued','processing']))) data-ai-pending="yes" @endif>
@forelse($runs as $run)
@php($result=json_decode($run->result??'null',true))
@php($section=$state['sections'][$run->section_key]??null)
<article class="disclosure-panel mb-5 p-5" data-ai-run="{{ $run->id }}" data-status="{{ $run->status }}">
<h3>{{ $state['schema']['sections'][$run->section_key]['fields'][$run->field_key]['label']??$run->field_key }}</h3>
<p class="ui-muted text-xs">{{ $run->model }} · {{ $run->status }} · {{ $run->created_at }} @if($run->applied_at) · Sudah diterapkan @endif</p>
@if($run->status==='completed'&&$result)
<p>{{ $result['explanation'] }}</p>
<h4>Usulan</h4>
@if(is_array($result['value']))<div class="ui-table-wrap"><table class="ui-table"><tbody>@foreach($result['value'] as $row)<tr>@foreach($row as $column=>$cell)<td><small>{{ $column }}</small><p class="whitespace-pre-wrap">{{ $cell }}</p></td>@endforeach</tr>@endforeach</tbody></table></div>
@else<pre class="whitespace-pre-wrap break-words">{{ $result['value']?:'Belum ada isian yang dapat diusulkan.' }}</pre>@endif
<h4>Sumber yang dikutip</h4>@forelse($result['citations'] as $citation)<blockquote class="mb-3"><a class="ui-link" href="{{ route('projects.assistant.source',[$project,$citation['document_id']]) }}#chunk-{{ $citation['chunk_id'] }}">{{ $citation['document'] }} · {{ $citation['locator'] }}</a><p class="whitespace-pre-wrap">{{ $citation['quote'] }}</p></blockquote>@empty<p class="ui-muted">Tidak ada kutipan pendukung.</p>@endforelse
@if($result['missing_questions'])<h4>Perlu konfirmasi developer</h4><ul class="list-disc pl-5">@foreach($result['missing_questions'] as $question)<li>{{ $question }}</li>@endforeach</ul>@endif
@if($section)<details class="mb-3"><summary>Bandingkan dengan isian saat ini</summary><pre class="whitespace-pre-wrap break-words">{{ json_encode($section['values'][$run->field_key]??'',JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details>@endif
@can('update',$project)
@if(($result['applicable']??false)&&!$run->applied_at)
@if(!$section||(int)$run->base_revision!==$section['revision']||(int)$run->st_form_version_id!==(int)$project->st_form_version_id)
<p class="ui-notice warning">Draf / konfigurasi berubah. Buat usulan baru; hasil ini tidak dapat menimpa isian terbaru.</p>
@else<form method="post" action="{{ route('projects.assistant.apply',[$project,$run->id]) }}" class="ui-stack">@csrf<input name="revision" type="hidden" value="{{ $section['revision'] }}">
<label><input type="checkbox" name="confirm_review" value="1" required> Saya telah memeriksa fakta produk, kutipan dan kecukupan usulan.</label>
@if(!empty($section['values'][$run->field_key]))<label><input type="checkbox" name="allow_overwrite" value="1" required> Ganti isian field yang sudah ada dengan usulan ini.</label>@endif
<button class="ui-button">Terapkan ke satu field</button></form>@endif
@endif @endcan
@elseif($run->status==='failed')<p role="alert">{{ $run->error_message }}</p>
@else<p role="status">Menunggu / sedang diproses. Status diperbarui otomatis ketika halaman sedang tidak diisi.</p>@endif
</article>@empty<p>Belum ada permintaan AI.</p>@endforelse
</div>{{ $runs->links() }}</section>
</div>
</x-layouts.app>
