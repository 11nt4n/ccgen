<nav class="project-tabs" aria-label="Pengelolaan pengajuan ST">
<a href="{{ route('projects.index') }}" class="ui-flex" @if(request('tab') !== 'documents') aria-current="page" @endif><x-ui.icon name="folder"/>Daftar pengajuan</a>
<a href="{{ route('projects.index',['tab'=>'documents']) }}" class="ui-flex" @if(request('tab') === 'documents') aria-current="page" @endif><x-ui.icon name="file"/>Dokumen &amp; review</a>
</nav>