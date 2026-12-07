<x-layouts.app title="Jejak audit proyek">
<x-ui.project-tabs :project="$project"/>
<div class="ui-content">

    <main class="mx-auto max-w-5xl p-6"><a href="{{ route('projects.overview', $project) }}" class="text-blue-700 underline">Kembali ke proyek</a><h1 class="my-5 text-3xl font-bold">Jejak audit: {{ $project->name }}</h1>
        <div class="overflow-x-auto rounded-xl border bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-100"><tr><th class="p-3">Waktu</th><th class="p-3">Aktor</th><th class="p-3">Aktivitas</th><th class="p-3">Subjek</th></tr></thead><tbody>
            @forelse($events as $event)<tr class="border-t"><td class="p-3">{{ $event->created_at }}</td><td class="p-3">{{ $event->actor_name ?? 'Akun dihapus' }}</td><td class="p-3">{{ str_replace('.', ' / ', $event->action) }}</td><td class="p-3">{{ $event->subject_type }} #{{ $event->subject_id }}</td></tr>
            @empty<tr><td colspan="4" class="p-5 text-slate-500">Belum ada aktivitas.</td></tr>@endforelse
        </tbody></table></div><div class="mt-5">{{ $events->links() }}</div>
    </main>
</div></x-layouts.app>
