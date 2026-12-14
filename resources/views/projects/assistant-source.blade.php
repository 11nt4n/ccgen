<x-layouts.app title="Kutipan sumber AI">
<div class="ui-content">
<a class="ui-button secondary" href="{{ route('projects.assistant.index',$project) }}">Kembali ke bantuan AI</a>
<h1>{{ $source->name }}</h1><p class="ui-muted">{{ $source->extraction_notice }}</p>
<p class="ui-muted text-xs">SHA-256 arsip asli: {{ $source->sha256 }}</p>
@if($source->source_type==='source_code')
@php($report=json_decode($source->analysis_report,true))
<section class="ui-card mb-3"><h2>Cakupan analisis source code</h2>
<p>Analisis statis; kode tidak dieksekusi. {{ count($report['indexed_files']) }} file diindeks; {{ count($report['skipped_files']) }} dilewati. {{ $report['indexed_bytes'] }} byte kode diperiksa. SHA file di bawah merujuk isi setelah redaksi.</p>
<p>Hasil ini belum membuktikan perilaku runtime, hasil pengujian, konfigurasi produksi atau kelulusan evaluasi. Berkas rahasia tertentu disaring; hapus seluruh rahasia dari ZIP sebelum unggah. Arsip asli disimpan privat dan tetap dapat berisi data yang tidak diindeks.</p>
<details><summary>File yang dianalisis</summary><ul>@foreach($report['indexed_files'] as $file)<li>{{ $file['path'] }} · {{ $file['indexed_lines'] }} baris · redaksi {{ $file['redactions'] }} · {{ $file['sha256'] }}</li>@endforeach</ul></details>
<details><summary>File yang dilewati</summary><ul>@foreach($report['skipped_files'] as $file)<li>{{ $file['path'] }} — {{ $file['reason'] }}</li>@endforeach</ul></details></section>
@endif
@foreach($chunks as $chunk)
<section id="chunk-{{ $chunk->id }}" class="ui-card mb-3"><h2>{{ $chunk->locator }}</h2><pre class="whitespace-pre-wrap break-words">{{ $chunk->content }}</pre></section>
@endforeach
</div>
</x-layouts.app>