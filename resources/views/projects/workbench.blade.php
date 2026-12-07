<x-layouts.app title="Editor Security Target">
<div class="page-heading"><div><p class="ui-caption">Workspace penyusunan dokumen</p><h1>{{ $project->profile?->toe_name ?? $project->name }}</h1><p>Susun tujuh bab ST berdasarkan fakta TOE dan sumber yang telah disetujui.</p></div><a href="{{ route('projects.documents.index',$project) }}" class="ui-button secondary"><x-ui.icon name="file"/> Dokumen &amp; review</a></div>
<x-ui.project-tabs :project="$project"/>
<div data-chapter-group class="editor-grid mb-6"><nav class="editor-chapters" aria-label="Tujuh bab Security Target">@foreach($sections as $key=>$label)<button type="button" data-chapter-button="{{ $key }}" aria-controls="chapter-{{ $key }}"><span class="chapter-number">{{ $loop->iteration }}</span><span>{{ preg_replace('/^\d+\.\s*/','',$label) }}</span>@if(trim($answers->get($key,''))!=='')<x-ui.icon name="check" class="ml-auto w-4"/>@endif</button>@endforeach</nav>
<div>@foreach($sections as $key=>$label)<section class="editor-paper" id="chapter-{{ $key }}" data-chapter-panel="{{ $key }}"><div class="section-heading"><div><p class="ui-caption">Bab {{ $loop->iteration }} dari {{ count($sections) }}</p><h2>{{ $label }}</h2></div><x-ui.icon name="edit"/></div><p class="ui-muted text-xs mb-5">Tulis isi bab berdasarkan data produk. Simpan perubahan sebelum berpindah halaman.</p><form method="post" action="{{ route('projects.sections.store',$project) }}">@csrf<input type="hidden" name="section_key" value="{{ $key }}"><label class="sr-only" for="section-{{ $key }}">{{ $label }}</label><textarea id="section-{{ $key }}" name="body" rows="14" required @cannot('update',$project) readonly @endcannot placeholder="Mulai tulis {{ strtolower(preg_replace('/^\d+\.\s*/','',$label)) }}...">{{ old('section_key')===$key ? old('body',$answers->get($key,'')) : $answers->get($key,'') }}</textarea><div class="editor-footer"><span>{{ trim($answers->get($key,''))!=='' ? 'Isi terakhir tersimpan di server' : 'Bab belum diisi' }} · Penyimpanan manual</span>@can('update',$project)<button class="ui-button" type="submit">Simpan bab</button>@endcan</div></form></section>@endforeach
<div class="ui-notice mt-5"><x-ui.icon name="sparkles"/><div><strong>Bantuan penyusunan AI lokal</strong><p class="mt-1">Saran AI perlu diperiksa sebelum diterapkan. <a class="ui-link" href="{{ route('projects.ai.index',$project) }}">Buka bantuan AI →</a></p></div></div></div></div>
<details class="disclosure-panel ui-content" id="traceability"><summary>Pernyataan keamanan, SFR &amp; matriks keterlacakan</summary><div class="ui-stack">
        <section class="grid gap-4 grid-cols-2">
            @foreach([
                ['problem', 'Masalah keamanan', $problems, ['threat' => 'Ancaman', 'policy' => 'Kebijakan', 'assumption' => 'Asumsi']],
                ['objective', 'Tujuan keamanan', $objectives, ['toe' => 'TOE', 'environment' => 'Lingkungan']],
                ['function', 'Fungsi TOE', $functions, []],
            ] as [$kind, $heading, $records, $subtypes])
                <div class="rounded-xl border bg-white p-5">
                    <h2 class="text-xl font-bold">{{ $heading }}</h2>
                    <ul class="mt-3 list-disc pl-5 text-sm">@forelse($records as $item)<li><strong>{{ $item->identifier }}</strong> — {{ $item->statement }}</li>@empty<li class="text-slate-500">Belum ada.</li>@endforelse</ul>
                    @can('update', $project)
                        <form method="post" action="{{ route('projects.statements.store', $project) }}" class="mt-4 space-y-2 border-t pt-4">
                            @csrf<input type="hidden" name="kind" value="{{ $kind }}">
                            <input name="identifier" placeholder="Identifier, mis. T.ACCESS" required class="w-full rounded border p-2">
                            @if($subtypes)<select name="subtype" required class="w-full rounded border p-2">@foreach($subtypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select>@endif
                            <textarea name="statement" placeholder="Pernyataan berdasarkan fakta TOE" rows="3" required class="w-full rounded border p-2"></textarea>
                            <button class="rounded bg-blue-700 px-4 py-2 text-white">Tambah</button>
                        </form>
                    @endcan
                </div>
            @endforeach
            <div class="rounded-xl border bg-white p-5">
                <h2 class="text-xl font-bold">SFR proyek</h2>
                <ul class="mt-3 list-disc pl-5 text-sm">@forelse($requirements as $item)<li><strong>{{ $item->identifier }}</strong> — {{ $item->sfr_title }}</li>@empty<li class="text-slate-500">Belum ada SFR. Kurasi katalog dahulu.</li>@endforelse</ul>
                @can('update', $project)
                    <form method="post" action="{{ route('projects.requirements.store', $project) }}" class="mt-4 space-y-2 border-t pt-4">
                        @csrf
                        <select name="sfr_component_id" required class="w-full rounded border p-2"><option value="">Pilih SFR dari katalog</option>@foreach($sfrOptions as $item)<option value="{{ $item->id }}">{{ $item->identifier }} — {{ $item->title }} ({{ $item->version }})</option>@endforeach</select>
                        <input name="identifier" placeholder="Identifier proyek" required class="w-full rounded border p-2">
                        <textarea name="rationale" placeholder="Alasan pemilihan SFR" rows="3" class="w-full rounded border p-2"></textarea>
                        <button class="rounded bg-blue-700 px-4 py-2 text-white">Tambah SFR</button>
                    </form>
                @endcan
            </div>
        </section>

        <section class="rounded-xl border bg-white p-5">
            <h2 class="text-xl font-bold">Keterlacakan</h2><p class="mt-1 text-sm text-slate-600">Hubungkan masalah → tujuan → SFR → fungsi TOE. ID yang ditampilkan berasal dari proyek ini.</p>
            <div class="mt-4 grid gap-3 grid-cols-3">
                @foreach([
                    ['problem_objective', 'Masalah → tujuan', $problems, $objectives, 'source_problem_id', 'target_objective_id'],
                    ['objective_requirement', 'Tujuan → SFR', $objectives, $requirements, 'source_objective_id', 'target_requirement_id'],
                    ['requirement_function', 'SFR → fungsi', $requirements, $functions, 'source_requirement_id', 'target_function_id'],
                ] as [$type, $label, $sourcesList, $targetsList, $sourceColumn, $targetColumn])
                    <div class="rounded-lg bg-slate-50 p-4"><h3 class="font-semibold">{{ $label }}</h3>
                        <ul class="my-2 list-disc pl-5 text-sm">@foreach($links->where('link_type', $type) as $link)
                            <li>{{ $sourcesList->firstWhere('id', $link->{$sourceColumn})?->identifier }} → {{ $targetsList->firstWhere('id', $link->{$targetColumn})?->identifier }}</li>
                        @endforeach</ul>
                        @can('update', $project)<form method="post" action="{{ route('projects.trace.store', $project) }}" class="space-y-2">
                            @csrf<input type="hidden" name="link_type" value="{{ $type }}">
                            <select name="source_id" required class="w-full rounded border p-2"><option value="">Sumber</option>@foreach($sourcesList as $item)<option value="{{ $item->id }}">{{ $item->identifier }}</option>@endforeach</select>
                            <select name="target_id" required class="w-full rounded border p-2"><option value="">Tujuan</option>@foreach($targetsList as $item)<option value="{{ $item->id }}">{{ $item->identifier }}</option>@endforeach</select>
                            <input name="rationale" placeholder="Rasional (opsional)" class="w-full rounded border p-2"><button class="rounded bg-slate-800 px-3 py-2 text-white">Hubungkan</button>
                        </form>@endcan
                    </div>
                @endforeach
            </div>
        </section>


</div></details>
</x-layouts.app>