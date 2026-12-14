@props(['project'])
@can('update',$project)
<div data-st-ai data-base="{{ url('/projects/'.$project->id.'/assistant') }}">
<button type="button" class="st-ai-launch" data-ai-open aria-expanded="false" aria-controls="st-ai-panel" aria-label="Buka asisten AI">✦ AI</button>
<aside id="st-ai-panel" class="st-ai-panel" hidden aria-label="Asisten AI lokal">
<header><div><strong>✦ Asisten AI</strong><p>Bantu susun Security Target dari source code</p></div><button type="button" class="ui-button secondary" data-ai-close aria-label="Tutup asisten AI">×</button></header>
<div class="st-ai-body">
<p class="ui-muted text-sm">Pilih folder source code produk atau unggah ZIP. AI lokal membaca kode untuk mengusulkan isi ST beserta rujukan file dan baris. Tinjau dan edit hasilnya; informasi yang tidak terbukti tetap perlu Anda lengkapi. PRD dan dokumentasi dapat ditambahkan sebagai sumber pelengkap.</p>
<form data-ai-upload class="ui-stack"><input type="hidden" name="kind" value="product">
<label>Sumber untuk bantuan AI<select data-ai-input-type><option value="file">ZIP / dokumen</option><option value="folder">Folder source code</option></select></label>
<label data-ai-file-label>Pilih ZIP, PDF, DOCX, atau TXT (maks. 20 MB)<input type="file" name="file" data-ai-file-input accept=".zip,.pdf,.docx,.txt" required></label>
<label data-ai-folder-label hidden>Pilih folder source code<input type="file" data-ai-folder-input webkitdirectory multiple disabled></label>
<p class="ui-muted text-xs">Folder dikemas otomatis; struktur file dipertahankan. Dependensi, data dan berkas rahasia yang dikenali dilewati. Batas kode: 500 file / 2 MB, 256 KiB per file.</p>
<div data-ai-source-summary class="ui-muted text-xs" role="status" aria-live="polite"></div>
<button data-ai-send class="ui-button" type="submit" disabled>Kirim</button>
<p class="ui-muted text-xs">Kirim sumber untuk langsung membantu semua kolom ST yang kosong. Periksa usulan AI sebelum menerapkannya; isian manual tetap dipertahankan.</p>
</form>
<ul data-ai-documents class="st-ai-documents"></ul>
<details class="ui-card ui-stack" data-ai-execution><summary>Pengujian source code (lanjutan)</summary>

<p class="ui-muted text-xs" data-ai-sandbox-health></p>
<label>Arsip source<select data-ai-execute-document></select></label>
<label>Runtime<select data-ai-execute-runtime><option value="python">Python</option><option value="node">Node.js</option><option value="php">PHP</option></select></label>
<label>Perintah uji (array JSON)<textarea data-ai-execute-command rows="2">["python","-m","unittest","discover","-v"]</textarea></label>
<p class="ui-muted text-xs">Gunakan perintah build/test produk. Dependensi harus tersedia pada image terisolasi; jaringan dimatikan. Hanya file yang tercantum pada cakupan indeks yang dijalankan, memakai byte aslinya. Rahasia inline dalam kode dapat terbaca di sandbox. File terlewat tidak diuji.</p>
<label><input type="checkbox" data-ai-execute-confirm> Saya berwenang menjalankan kode ini dan sudah memeriksa cakupannya.</label>
<button type="button" class="ui-button secondary" data-ai-execute-start>Jalankan dalam sandbox</button>
<ul data-ai-execution-results></ul>
</details>
<p data-ai-health class="ui-muted text-sm"></p>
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
