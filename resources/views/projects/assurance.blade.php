<x-layouts.app title="Paket evaluasi EAL1">
<div class="page-heading"><div><p class="ui-caption">CC:2022 Revision 1 · {{ $project->name }}</p><h1>Paket evaluasi EAL1 — 13 komponen</h1><p>Isi ST, dokumen pendukung, dan pencatatan evaluasi independen dalam satu pengajuan.</p></div><a class="ui-button secondary" href="{{ route('projects.overview',$project) }}">Kembali ke Detail</a></div>
<div class="assurance-grid">
<nav class="structured-navigation" aria-label="Seluruh komponen EAL1">
<x-ui.eal1-navigation :project="$project" :selected="$selected"/>
</nav>
<main>
<section class="ui-card mb-5" data-assurance-component="{{ $selected }}">
<p class="ui-caption">{{ $assuranceItem['class'] }} · {{ $assuranceItem['reference'] }}</p><h2>{{ $selected }} — {{ $assuranceItem['title'] }}</h2>
<p><a class="ui-link" href="{{ $state['source'] }}" target="_blank" rel="noopener">Acuan komponen: CC Part 3</a></p>
@if($assuranceItem['st_section'])<p>Isian pengembang menggunakan bagian ST yang sudah ada, tanpa menyalin atau memisahkan datanya.</p><a class="ui-button mb-5" href="{{ route('projects.workbench',[$project,'section'=>$assuranceItem['st_section']]) }}">Buka {{ $state['package']['st_type'] }} — {{ $assuranceItem['title'] }}</a>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach(['developer'=>'Dokumen / bukti pengembang','review'=>'Catatan pemeriksaan dan evaluasi independen'] as $lane=>$label)
@php($editable=$lane==='developer'?auth()->user()->can('update',$project):$canReview)
<form method="post" action="{{ route('projects.assurance.save',[$project,$selected]) }}" data-assurance-form class="mb-5">
@csrf<input type="hidden" name="revision" value="{{ $assuranceItem['revision'] }}"><input type="hidden" name="lane" value="{{ $lane }}">
<h3>{{ $label }}</h3>
@if($lane==='review')<p class="ui-muted text-sm">Diisi anggota dengan hak reviewer yang berbeda dari pembuat pengajuan. Pencatatan internal ini tidak membuktikan status laboratorium atau keputusan sertifikasi.</p>@endif
<x-ui.assurance-fields :fields="$assuranceItem[$lane.'_fields']" :values="$assuranceItem['values']" :files="$files" :editable="$editable"/>
@if($editable)<button class="ui-button mt-5" type="submit">Simpan {{ $lane==='developer'?'bukti pengembang':'catatan review' }}</button>@endif
<p role="status" aria-live="polite" data-assurance-message></p>
</form>
@endforeach
</section>
<section class="ui-card"><h2>Riwayat komponen</h2><p class="ui-muted text-sm">Sepuluh revisi terakhir. Muat ulang halaman setelah menyimpan untuk memperbarui daftar riwayat.</p>
@forelse($history as $entry)<details class="mb-3"><summary>Revisi {{ $entry->revision }} · {{ $entry->created_at }} · pengguna #{{ $entry->actor_id }}</summary><pre class="whitespace-pre-wrap break-words text-xs">{{ json_encode(json_decode($entry->values,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details>@empty<p>Belum ada revisi bukti komponen.</p>@endforelse
</section>
</main></div>
<x-ui.st-ai-panel :project="$project"/>
</x-layouts.app>
