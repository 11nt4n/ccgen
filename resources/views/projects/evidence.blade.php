<x-layouts.app title="Bukti proyek">
<x-ui.project-tabs :project="$project"/>
<div class="ui-content">

    <main class="mx-auto max-w-5xl space-y-6 p-6">
        <div><a href="{{ route('projects.overview', $project) }}" class="text-blue-700 underline">Kembali ke proyek</a><h1 class="mt-3 text-3xl font-bold">Bukti: {{ $project->name }}</h1><p class="mt-1 text-slate-600">Berkas disimpan privat. Hash SHA-256 diperiksa sebelum unduhan.</p></div>
        @if(session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="rounded bg-red-50 p-3 text-red-800">{{ $errors->first() }}</div>@endif
        @canany(['update','review'], $project)
            <form method="post" action="{{ route('projects.evidence.store', $project) }}" enctype="multipart/form-data" class="rounded-xl border bg-white p-5">
                @csrf<label for="evidence-file" class="mb-2 block font-semibold">Unggah bukti PDF, PNG, atau JPEG (maksimum 10 MB)</label>
                <input id="evidence-file" type="file" name="file" accept=".pdf,.png,.jpg,.jpeg" required class="block w-full rounded border p-2">
                <button class="mt-3 rounded bg-blue-700 px-4 py-2 text-white">Unggah</button>
            </form>
        @endcanany
        <section class="rounded-xl border bg-white p-5"><h2 class="mb-4 text-xl font-bold">Daftar bukti</h2>
            <div class="space-y-4">@forelse($files as $file)
                <article class="rounded-lg border p-4"><div class="flex flex-wrap items-center justify-between gap-3"><div><strong>{{ $file->original_name }}</strong><p class="text-sm text-slate-600">{{ number_format($file->size_bytes / 1024, 1) }} KB · {{ $file->status }} · SHA-256: <code class="break-all">{{ $file->sha256 }}</code></p></div><a href="{{ route('projects.evidence.download', [$project, $file->id]) }}" class="text-blue-700 underline">Unduh</a></div>
                    @can('update', $project)
                        <form method="post" action="{{ route('projects.evidence.link', [$project, $file->id]) }}" class="mt-3 flex flex-wrap gap-2 border-t pt-3">
                            @csrf
                            <select name="target_type" required class="rounded border p-2" onchange="this.form.querySelectorAll('[data-target]').forEach(x => x.hidden = x.dataset.target !== this.value)">
                                <option value="">Pilih jenis pernyataan</option><option value="problem">Masalah</option><option value="objective">Tujuan</option><option value="requirement">SFR</option><option value="function">Fungsi</option>
                            </select>
                            <select name="target_id" required class="rounded border p-2">
                                <option value="">Pilih pernyataan</option>
                                @foreach(['problem' => $problems, 'objective' => $objectives, 'requirement' => $requirements, 'function' => $functions] as $type => $items)
                                    @foreach($items as $item)<option value="{{ $item->id }}" data-target="{{ $type }}" hidden>{{ $item->identifier }}</option>@endforeach
                                @endforeach
                            </select>
                            <button class="rounded bg-slate-800 px-3 py-2 text-white">Hubungkan</button>
                        </form>
                    @endcan
                    <p class="mt-2 text-xs text-slate-500">{{ $links->where('evidence_file_id', $file->id)->count() }} hubungan</p>
                </article>
            @empty<p class="text-slate-500">Belum ada bukti.</p>@endforelse</div>
        </section>
    </main>
</div></x-layouts.app>
