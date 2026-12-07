<div class="project-grid">
@forelse($projects as $project)<x-ui.project-card :project="$project" :summary="$summaries[$project->id]"/>@empty<div class="ui-card col-span-full"><x-ui.empty title="Belum ada pengajuan" description="Buat pengajuan untuk mulai menyusun dokumen Security Target."/></div>@endforelse
</div>