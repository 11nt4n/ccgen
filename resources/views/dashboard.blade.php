<x-layouts.app title="Proyek saya">
<div class="page-heading"><div><p class="ui-caption">Pengajuan Security Target</p><h1>Proyek saya</h1><p>Pantau kelengkapan dan lanjutkan penyusunan dokumen ST.</p></div><a href="{{ route('projects.create') }}" class="ui-button accent"><x-ui.icon name="plus"/> Buat Pengajuan</a></div>
<livewire:projects-index />
</x-layouts.app>