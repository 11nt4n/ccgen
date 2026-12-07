<x-layouts.app title="Katalog Common Criteria">
<div class="page-heading"><div><p class="ui-caption">Referensi penyusunan Security Target</p><h1>Katalog Komponen CC (SFR &amp; SAR)</h1><p>Telusuri versi standar, komponen keamanan, dan paket assurance yang telah dikurasi.</p></div><span class="hero-tag"><x-ui.icon name="book"/> Common Criteria</span></div>
<div class="ui-notice"><x-ui.icon name="info"/><span>Hanya standar dan komponen yang disetujui yang dapat dipakai pada proyek. Pilih SFR sesuai kebutuhan TOE, dan EAL sesuai target assurance.</span></div>
<div class="search-field mb-6"><x-ui.icon name="search"/><label class="sr-only" for="catalog-search">Cari katalog</label><input id="catalog-search" type="search" data-catalog-filter placeholder="Cari identifier, judul komponen, atau paket EAL..."></div>
<div data-catalog-empty hidden class="ui-card mb-6"><x-ui.empty icon="search" title="Tidak ada komponen cocok" description="Coba identifier atau kata kunci lain."/></div>
@if($manage)<details class="disclosure-panel ui-content mb-6"><summary>Tambah versi standar</summary>        @if($manage)
            <form method="post" action="{{ route('catalog.standards.store') }}" class="mb-8 grid gap-3 rounded-xl border bg-white p-5 grid-cols-4">
                @csrf
                <h2 class="font-bold col-span-4">Tambah versi standar</h2>
                <input name="name" placeholder="Nama, mis. Common Criteria" required class="rounded border p-2">
                <input name="version" placeholder="Versi, mis. 2022 R1" required class="rounded border p-2">
                <input name="scheme" placeholder="Skema (opsional)" class="rounded border p-2">
                <button class="rounded bg-blue-700 p-2 text-white">Simpan draf</button>
            </form>
        @endif
</details>@endif
@forelse($standards as $standard)
<section class="ui-card mb-6 ui-content"><div class="section-heading"><div><p class="ui-caption">Versi standar</p><h2>{{ $standard->name }} {{ $standard->version }}</h2></div><div class="ui-actions"><x-ui.status :status="$standard->status"/>@if($manage && $standard->status!=='approved')<form method="post" action="{{ route('catalog.approve',['kind'=>'standard','id'=>$standard->id]) }}">@csrf<button class="ui-button secondary">Setujui standar</button></form>@endif</div></div>
<div class="catalog-grid">@foreach(['sfr'=>'SFR · CC Part 2','sar'=>'SAR · CC Part 3','eals'=>'Paket EAL'] as $kind=>$label)@php($items=['sfr'=>$sfr,'sar'=>$sar,'eals'=>$eals][$kind]->get($standard->id,collect()))@foreach($items as $item)<article class="catalog-item" data-catalog-item><div class="ui-between"><span class="eal-tag">{{ $label }}</span><x-ui.status :status="$item->status"/></div><h3>{{ $item->identifier }}</h3><p>{{ $item->title ?? 'Paket persyaratan assurance pada versi standar ini.' }}</p><details><summary>Detail referensi</summary><p class="mt-3">{{ $standard->name }} {{ $standard->version }}</p>@if(isset($item->cc_source_id))@php($source=$sources->get($standard->id,collect())->firstWhere('id',$item->cc_source_id))@if($source)<p>{{ $source->title }}</p><a href="{{ $source->uri }}" class="ui-link break-all" target="_blank" rel="noopener noreferrer">Lihat sumber</a>@endif @endif</details>@if($manage && $item->status!=='approved')<form method="post" action="{{ route('catalog.approve',['kind'=>$kind==='eals' ? 'eal' : $kind,'id'=>$item->id]) }}" class="mt-4">@csrf<button class="ui-button secondary">Setujui komponen</button></form>@endif</article>@endforeach @endforeach</div>
@if($sfr->get($standard->id,collect())->isEmpty() && $sar->get($standard->id,collect())->isEmpty() && $eals->get($standard->id,collect())->isEmpty())<x-ui.empty icon="book" title="Komponen belum tersedia" description="Komponen terkurasi akan ditampilkan setelah ditambahkan dan disetujui."/>@endif
<details class="disclosure-panel mt-5"><summary>Sumber dokumen standar</summary><div class="ui-stack">@forelse($sources->get($standard->id,collect()) as $source)<article><div class="ui-between"><a class="ui-link" href="{{ $source->uri }}" target="_blank" rel="noopener noreferrer">{{ $source->title }}</a><x-ui.status :status="$source->status"/></div><p class="text-xs ui-muted mt-2">{{ $source->source_type }}</p>@if($manage && $source->status!=='approved')<form method="post" action="{{ route('catalog.approve',['kind'=>'source','id'=>$source->id]) }}">@csrf<button class="ui-button secondary">Setujui sumber</button></form>@endif</article>@empty<p class="ui-muted text-sm">Belum ada sumber.</p>@endforelse</div></details>
@if($manage)<details class="disclosure-panel mt-5"><summary>Kelola sumber, komponen &amp; pemetaan EAL–SAR</summary>                @if($manage)
                    <div class="mt-6 grid gap-4 border-t pt-5 grid-cols-2">
                        <form method="post" action="{{ route('catalog.sources.store', $standard->id) }}" class="space-y-2">
                            @csrf<h3 class="font-semibold">Tambah sumber</h3>
                            <input name="title" placeholder="Judul dokumen" required class="w-full rounded border p-2">
                            <select name="source_type" class="w-full rounded border p-2">@foreach(['part1','part2','part3','part4','part5','cem','errata','other'] as $type)<option>{{ $type }}</option>@endforeach</select>
                            <input name="uri" type="url" placeholder="https://..." required class="w-full rounded border p-2">
                            <input name="sha256" placeholder="SHA-256 berkas (opsional)" class="w-full rounded border p-2">
                            <button class="rounded bg-slate-800 px-4 py-2 text-white">Simpan sumber</button>
                        </form>
                        <form method="post" action="{{ route('catalog.components.store', $standard->id) }}" class="space-y-2">
                            @csrf<h3 class="font-semibold">Tambah komponen terkurasi</h3>
                            <select name="kind" class="w-full rounded border p-2"><option value="sfr">SFR</option><option value="sar">SAR</option></select>
                            <input name="identifier" placeholder="Identifier, mis. FAU_GEN.1" required class="w-full rounded border p-2">
                            <input name="title" placeholder="Judul komponen" required class="w-full rounded border p-2">
                            <select name="cc_source_id" required class="w-full rounded border p-2"><option value="">Pilih sumber</option>@foreach($sources->get($standard->id, collect()) as $source)<option value="{{ $source->id }}">{{ $source->title }}</option>@endforeach</select>
                            <button class="rounded bg-slate-800 px-4 py-2 text-white">Simpan komponen</button>
                        </form>
                        <form method="post" action="{{ route('catalog.eals.store', $standard->id) }}" class="space-y-2">
                            @csrf<h3 class="font-semibold">Tambah paket EAL</h3><select name="identifier" class="w-full rounded border p-2">@for($n = 1; $n <= 7; $n++)<option>EAL{{ $n }}</option>@endfor</select>
                            <button class="rounded bg-slate-800 px-4 py-2 text-white">Simpan EAL</button>
                        </form>
                        <form method="post" action="{{ route('catalog.eal_sar.store', $standard->id) }}" class="space-y-2">
                            @csrf<h3 class="font-semibold">Tautkan SAR ke EAL</h3>
                            <select name="eal_package_id" required class="w-full rounded border p-2"><option value="">Pilih EAL</option>@foreach($eals->get($standard->id, collect()) as $item)<option value="{{ $item->id }}">{{ $item->identifier }}</option>@endforeach</select>
                            <select name="sar_component_id" required class="w-full rounded border p-2"><option value="">Pilih SAR</option>@foreach($sar->get($standard->id, collect()) as $item)<option value="{{ $item->id }}">{{ $item->identifier }}</option>@endforeach</select>
                            <button class="rounded bg-slate-800 px-4 py-2 text-white">Tautkan</button>
                        </form>
                    </div>
                @endif
</details>@endif
</section>
@empty<div class="ui-card"><x-ui.empty icon="book" title="Belum ada versi standar yang disetujui" description="Katalog menampilkan data yang dikurasi pengelola. Hubungi administrator untuk menyiapkan referensi standar."/></div>@endforelse
</x-layouts.app>