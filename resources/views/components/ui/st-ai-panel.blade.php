@props(['project'])
@can('update',$project)
<div data-st-ai data-base="{{ url('/projects/'.$project->id.'/assistant') }}">
<button type="button" class="st-ai-launch" data-ai-open aria-expanded="false" aria-controls="st-ai-panel" aria-label="Buka asisten AI">✦ AI</button>
<aside id="st-ai-panel" class="st-ai-panel" hidden aria-label="Asisten AI lokal">
<header><div><strong>✦ Asisten AI</strong><p>Bantu isi Security Target dari dokumen Anda</p></div><button type="button" class="ui-button secondary" data-ai-close aria-label="Tutup asisten AI">×</button></header>
<div class="st-ai-body">
<p class="ui-muted text-sm">Unggah PRD atau dokumentasi produk. AI lokal mengusulkan isi kolom kosong beserta sumbernya. Tinjau sebelum menerapkan; semua kolom tetap dapat Anda edit sendiri.</p>
<form data-ai-upload class="ui-stack"><label>Dokumen produk (PDF, DOCX, TXT; maks. 10 MB)<input type="file" name="file" accept=".pdf,.docx,.txt" required></label><input type="hidden" name="kind" value="product"><button class="ui-button secondary" type="submit">Unggah dokumen</button></form>
<ul data-ai-documents class="st-ai-documents"></ul>
<p data-ai-health class="ui-muted text-sm"></p>
<label>Bagian yang dibantu<select data-ai-scope><option value="starter">Isian awal produk</option><option value="all">Semua kolom kosong</option></select></label>
<button type="button" class="ui-button" data-ai-start>Bantu isi kolom kosong</button>
<p class="ui-muted text-xs">Pemrosesan berjalan di latar belakang dan dapat memerlukan beberapa menit per kelompok kolom. Anda dapat menutup panel dan melanjutkan mengisi.</p>
<div role="status" aria-live="polite" data-ai-message></div>
<div class="ui-between"><strong data-ai-progress></strong><button type="button" class="ui-link" data-ai-cancel hidden>Hentikan antrean</button></div>
<label>Riwayat bantuan<select data-ai-history><option value="">Terbaru</option></select></label>
<button type="button" class="ui-link" data-ai-refresh>Perbarui hasil</button>
<div data-ai-results class="ui-stack"></div>
<label class="st-ai-confirm"><input type="checkbox" data-ai-confirm> Saya sudah memeriksa isi dan kutipan sumber usulan yang dipilih.</label>
<button type="button" class="ui-button" data-ai-apply>Terapkan usulan terpilih</button>
</div></aside></div>
@endcan
