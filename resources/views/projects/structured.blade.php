<x-layouts.app :title="$state['schema']['eal']==='EAL1'?'Paket EAL1 · 13 komponen':'Editor ST EAL2'">
<div class="page-heading"><div><p class="ui-caption">{{ $state['schema']['reference'] }} · {{ $state['schema']['eal'] }}</p><h1>{{ $project->profile?->toe_name ?? $project->name }}</h1><p>Isi section dalam urutan bebas. Perubahan disimpan otomatis setelah 1 detik.</p></div><a class="ui-button secondary" href="{{ route('projects.overview',$project) }}">← Kembali ke Detail</a></div>
<x-ui.project-tabs :project="$project"/>
<div class="ui-notice warning"><x-ui.icon name="info"/><span>Versi awal form dinamis. Kelengkapan field belum membuktikan kesesuaian CC. Validasi penuh SFR, operasi, dependency, mapping dan final PDF belum tersedia. Draf lama tetap terpisah.</span></div>
@if($legacySections->isNotEmpty())
<details class="disclosure-panel mb-5" data-legacy-reference><summary>Referensi isian editor lama ({{ $legacySections->count() }} bab)</summary><p class="ui-muted text-sm">Isi lama disimpan utuh sebagai referensi. Salin bagian yang relevan ke field baru setelah diperiksa. Referensi ini tidak dihitung sebagai kelengkapan form baru.</p>@foreach($legacySections as $legacy)<section class="mb-5"><h3>{{ $legacy['title'] }}</h3><pre class="whitespace-pre-wrap break-words text-sm">{{ $legacy['body'] }}</pre></section>@endforeach</details>
@endif
@if(isset($state['schema']['assurance_package']))<x-ui.assurance-package :package="$state['schema']['assurance_package']"/>@endif
<div data-structured-editor data-state="{{ json_encode($state) }}" data-position="{{ $position }}" data-save-url="{{ route('projects.structured.save',$project) }}" data-position-url="{{ route('projects.structured.position',$project) }}" data-preview-url="{{ route('projects.structured.preview',$project) }}" data-exit-url="{{ route('projects.overview',$project) }}" data-can-edit="{{ auth()->user()->can('update',$project) ? 'yes' : 'no' }}">
<div class="ui-card mb-5"><div class="ui-between"><strong data-overall-progress>{{ $state['completed'] }}/{{ $state['total'] }} field awal · {{ $state['progress'] }}%</strong><span role="status" aria-live="polite" data-save-status>Data tersimpan di server</span><button type="button" class="ui-button secondary" data-retry hidden>Coba simpan lagi</button></div><p class="ui-muted text-xs mt-3 mb-0">Progres menghitung field wajib yang berlaku pada konfigurasi form ini. Pemeriksaan normatif lengkap masih tertunda. Isi teknis untuk dokumen berbahasa Inggris; aplikasi tidak menerjemahkan klaim keamanan secara otomatis.</p></div>
<div class="structured-workspace"><div class="structured-grid">
<nav class="structured-navigation" aria-label="{{ $state['schema']['eal']==='EAL1'?'Seluruh 13 komponen EAL1':'Section ST dinamis' }}">
@if($state['schema']['eal']==='EAL1')
<x-ui.eal1-navigation :project="$project" :schema="$state['schema']" :state="$state"/>
@else
@foreach($state['schema']['sections'] as $key=>$section)<button type="button" data-structured-nav="{{ $key }}" aria-controls="structured-{{ $key }}"><span class="chapter-number">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span>{{ $section['title'] }}<small>{{ $section['component'] }}</small><small data-section-progress="{{ $key }}">{{ $state['sections'][$key]['progress'] }}% field awal</small></span><span data-section-check="{{ $key }}" aria-hidden="true"></span></button>@endforeach
@endif
</nav>
<div class="structured-forms">
@foreach($state['schema']['sections'] as $key=>$section)
<section class="ui-card structured-section" id="structured-{{ $key }}" data-structured-section="{{ $key }}" @if(!$loop->first) hidden @endif>
<p class="ui-caption">{{ $section['component'] }} · {{ $section['reference'] }}</p><h2>{{ $loop->iteration }}. {{ $section['title'] }}</h2>
<p class="ui-muted text-xs">Gunakan fakta produk yang dapat diverifikasi. Field bertanda * wajib pada konfigurasi aplikasi. Isian parsial tetap dapat disimpan.</p>
@if($key==='conformance')<div class="ui-notice">CC:2022 Revision 1 · Single-assurance ST · {{ $state['schema']['eal'] }} (ditetapkan dari EAL pengajuan)</div>@endif
@if($key==='requirements')<div class="ui-notice warning">Isi SFR, element dan operasi pada tabel di bawah berdasarkan sumber resmi. Katalog pilihan otomatis dan validasi normatif belum tersedia. Pilih SFR sesuai fungsi produk; EAL tidak menentukan SFR universal.</div><details class="mb-5"><summary>Baseline SAR — read-only ({{ count($state['schema']['baseline_sars']) }} komponen)</summary><p class="ui-muted text-xs">{{ $state['schema']['baseline_source'] }}</p>@if(isset($state['schema']['assurance_package']))<ul class="list-disc pl-5">@foreach($state['schema']['assurance_package']['components'] as $component)<li>{{ $component['id'] }} — {{ $component['title'] }} ({{ $component['class'] }})</li>@endforeach</ul>@else<ul class="list-disc pl-5">@foreach($state['schema']['baseline_sars'] as $component)<li>{{ $component }}</li>@endforeach</ul>@endif</details>@endif
<div class="ui-stack">
@foreach($section['fields'] as $fieldKey=>$field)
@php($value=$state['sections'][$key]['values'][$fieldKey] ?? ($field['type']==='table' ? [] : ''))
<div class="form-field" data-structured-field="{{ $fieldKey }}" @if(isset($field['when'])) data-when="{{ json_encode($field['when']) }}" @endif>
<label for="st-{{ $key }}-{{ $fieldKey }}">{{ $field['label'] }} @if($field['required'])<span class="field-required">*</span>@else<small>Opsional</small>@endif</label>
@if($field['type']==='table')
<div data-dynamic-table="{{ $fieldKey }}"><div class="ui-table-wrap"><table class="ui-table structured-input-table" aria-label="{{ $field['label'] }}"><thead><tr>@foreach($field['columns'] as $label)<th scope="col">{{ $label }}</th>@endforeach<th scope="col">Tindakan</th></tr></thead><tbody>
@foreach($value as $row)<tr>@foreach($field['columns'] as $column=>$label)<td><textarea data-column="{{ $column }}" rows="3" maxlength="10000" aria-label="{{ $label }}" @cannot('update',$project) readonly @endcannot>{{ $row[$column] ?? '' }}</textarea></td>@endforeach<td>@can('update',$project)<button type="button" class="ui-link" data-remove-row>Hapus</button>@endcan</td></tr>@endforeach
</tbody></table></div>
<template><tr>@foreach($field['columns'] as $column=>$label)<td><textarea data-column="{{ $column }}" rows="3" maxlength="10000" aria-label="{{ $label }}"></textarea></td>@endforeach<td><button type="button" class="ui-link" data-remove-row>Hapus</button></td></tr></template>
@can('update',$project)<button type="button" class="ui-button secondary mt-3" data-add-row>+ Tambah baris</button>@endcan<small>Maksimal 100 baris. Pergeseran horizontal tersedia untuk tabel lebar.</small></div>
@elseif($field['type']==='select')<select id="st-{{ $key }}-{{ $fieldKey }}" data-field-value @cannot('update',$project) disabled @endcannot><option value="">Belum diisi</option>@foreach($field['options'] as $option=>$label)<option value="{{ $option }}" @selected($value===$option)>{{ $label }}</option>@endforeach</select>
@elseif($field['type']==='textarea')<textarea id="st-{{ $key }}-{{ $fieldKey }}" data-field-value rows="5" maxlength="20000" @cannot('update',$project) readonly @endcannot>{{ $value }}</textarea>
@else<input id="st-{{ $key }}-{{ $fieldKey }}" data-field-value type="{{ $field['type'] }}" value="{{ $value }}" maxlength="20000" @cannot('update',$project) readonly @endcannot>
@endif
</div>
@endforeach
</div>
<div class="ui-actions mt-6">@can('update',$project)<button type="button" class="ui-button" data-save-section>Simpan Draf</button><button type="button" class="ui-button secondary" data-save-exit>Simpan &amp; keluar</button>@endcan</div>
<div class="ui-between mt-5"><button type="button" class="ui-button secondary" data-previous-section>Section sebelumnya</button><button type="button" class="ui-button secondary" data-next-section>Section berikutnya</button></div>
</section>@endforeach
</div>
<aside class="structured-preview ui-card" aria-label="Preview PDF ST"><div class="section-heading"><h2>Live PDF preview</h2><button type="button" class="ui-link" data-refresh-preview>Refresh</button></div><p class="ui-muted text-xs">DRAFT — NOT FOR SUBMISSION. Preview memakai data terakhir yang berhasil disimpan.</p><div class="ui-actions mb-3"><button type="button" class="ui-button secondary" data-preview-zoom="-10" aria-label="Perkecil PDF">−</button><button type="button" class="ui-button secondary" data-preview-zoom="10" aria-label="Perbesar PDF">+</button><button type="button" class="ui-button secondary" data-preview-fit>Fit width</button><button type="button" class="ui-link" data-preview-fullscreen>Layar penuh</button></div><iframe title="Preview PDF Security Target" data-pdf-frame src="{{ route('projects.structured.preview',$project) }}#toolbar=1&amp;zoom=page-width"></iframe><p class="ui-muted text-xs" data-preview-status>Nomor halaman, jumlah halaman dan navigasi tersedia pada toolbar pembaca PDF.</p><a class="ui-link text-xs" href="{{ route('projects.structured.preview',$project) }}" target="_blank" rel="noopener">Buka preview PDF</a></aside>
</div></div>
<section class="ui-card mt-6" id="structured-validation"><div class="ui-between"><h2>Review &amp; validasi awal</h2><button type="button" class="ui-button" disabled aria-describedby="pdf-lock-reasons">Download PDF final</button></div><div id="pdf-lock-reasons">@foreach($state['blockers'] as $blocker)<p class="ui-muted text-sm">{{ $blocker }}</p>@endforeach</div><h3>Field yang belum lengkap</h3><ul class="structured-missing" data-missing-fields></ul><p class="ui-muted text-xs">Bukti evaluasi pendukung dikelola terpisah melalui tab Bukti pendukung dan tidak menjadi syarat otomatis untuk kelengkapan isi ST.</p></section>
</div>
<x-ui.st-ai-panel :project="$project"/> 
</x-layouts.app>