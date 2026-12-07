<x-layouts.app title="Bantuan AI ST">
<x-ui.project-tabs :project="$project"/>
<div class="ui-content">

    <main class="mx-auto max-w-5xl space-y-6 p-6">
        <div><a href="{{ route('projects.overview', $project) }}" class="text-blue-700 underline">Kembali ke proyek</a><h1 class="mt-3 text-3xl font-bold">Bantuan AI: {{ $project->name }}</h1><p class="mt-2 text-slate-600">Model lokal {{ $model }} menyusun saran dari data proyek. Baca dan periksa sebelum menerapkannya ke bab ST.</p></div>
        @if(session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</p>@endif
        @if($errors->any())<p role="alert" class="rounded bg-red-50 p-3 text-red-800">{{ $errors->first() }}</p>@endif
        @if(! $enabled)<p class="rounded border border-amber-300 bg-amber-50 p-4">AI belum aktif pada server. Pembuatan draf manual dan DOCX tetap dapat digunakan.</p>@endif
        @can('update', $project)<form method="post" action="{{ route('projects.ai.request', $project) }}" class="rounded-xl border bg-white p-5">
            @csrf<label for="ai-section" class="mb-2 block font-semibold">Bagian yang dibantu</label><select id="ai-section" name="section_key" class="w-full rounded border p-2">@foreach($sections as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
            <button @disabled(! $enabled) class="mt-3 rounded bg-blue-700 px-4 py-2 text-white disabled:opacity-50">Buat saran draf</button>
        </form>@endcan
        <section class="rounded-xl border bg-white p-5"><h2 class="mb-4 text-xl font-bold">Hasil bantuan</h2><div class="space-y-4">@forelse($runs as $run)
            <article class="rounded-lg border p-4"><div class="flex flex-wrap justify-between gap-2"><strong>{{ $sections[$run->section_key] ?? $run->section_key }}</strong><span class="text-sm">{{ $run->status }} · {{ $run->created_at }}</span></div>
                @if($run->status === 'completed')
                    <p class="mt-3 whitespace-pre-wrap text-sm">{{ $run->draft_text }}</p>
                    @php($citations = json_decode($run->cited_sources ?? '[]', true))
                    <p class="mt-2 text-xs text-slate-500">SFR yang disebut: {{ implode(', ', $citations ?: []) ?: 'Tidak ada' }} · Perlu tinjauan manusia</p>
                    @can('update', $project)<form method="post" action="{{ route('projects.ai.apply', [$project, $run->id]) }}" class="mt-3" onsubmit="return confirm('Ganti isi bab dengan saran AI ini?')">@csrf<button class="rounded bg-slate-800 px-4 py-2 text-white">Gunakan setelah diperiksa</button></form>@endcan
                @elseif($run->status === 'failed')<p role="alert" class="mt-2 text-sm text-red-700">{{ $run->error_message ?: 'Model lokal tidak tersedia.' }}</p>
                @else<p class="mt-2 text-sm text-slate-500">Pekerjaan sedang diproses. Muat ulang halaman untuk melihat hasil.</p>@endif
            </article>
        @empty<p class="text-slate-500">Belum ada permintaan AI.</p>@endforelse</div></section>
    </main>
</div></x-layouts.app>
