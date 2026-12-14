# Implementasi ST dari source code — 10 Desember 2026

## Yang sudah diterapkan

- ZIP source produk menjadi sumber RAG lokal; dokumen PRD tetap dapat ditambahkan.
- Indeks memuat file/baris, hash arsip dan file, cakupan yang masuk/terlewat, serta redaksi.
- Perlindungan ZIP: traversal, symlink, nama khusus Windows, duplikasi path, batas ukuran/kompresi dan jumlah file.
- Konteks ST mengutamakan dokumentasi produk dan implementasi; kode pengujian tidak dianggap bukti eksekusi. Temuan hasil uji yang gagal tetap dibawa sebagai konteks.
- Kutipan LLM source code dibatasi JSON schema ke kutipan literal yang tersedia, lalu diverifikasi ulang. Deskripsi yang hanya berupa nama ditolak.
- Usulan ditinjau sebelum diterapkan. Isian manual dan otorisasi proyek dipertahankan.
- Jalur eksekusi sandbox: API, queue khusus, profil runtime PHP/Node/Python, batas sumber daya, log privat dan pengindeksan hasil. Jalur ini belum aktif karena engine terisolasi dengan disk di D belum diprovisikan.
- Source Secure Vault yang diberikan pengguna diuji terpisah oleh operator dari snapshot D, dengan data sintetis. Ini berbeda dari eksekusi ZIP otomatis pada web.

## Hasil pengujian

- Suite CCGen: 80 tes, 807 assertions, 78 lulus dan 2 live opt-in dilewati, sebelum penambahan pembatasan kutipan terakhir.
- Source terfokus: 9 tes / 72 assertions lulus.
- Setelah skema kutipan literal dan diagnostik privat: 19 tes / 178 assertions lulus (source, batch AI, dan bantuan dokumen lama).
- Source dummy: alur browser unggah ZIP, lingkup semua bagian, pemblokiran sandbox, inferensi Qwen, kutipan file/baris, review dan penerapan lulus.
- Secure Vault: 48/49 pemeriksaan lulus. Pemeriksaan mencakup lint PHP, tes PHP/Node tertentu, dan startup backend/frontend HTTP 200. folder_api_integration gagal pada pemeriksaan validitas rantai audit. Hasil ini bukan coverage seluruh kode atau hasil evaluasi Common Criteria.
- Indeks Secure Vault: 90 file diindeks, 27 terlewat, 1.117 potongan, 955.807 byte.
- Uji kualitas pertama menemukan nama produk saja di kolom deskripsi; hasil tersebut diarsipkan sebagai eksperimen tidak memadai. Uji berikutnya menolak kutipan tidak persis. Pemilihan konteks, instruksi kolom, validator deskripsi dan skema kutipan diperbaiki.

## File baru utama

- app/Domain/Submissions/SourceCodeExtractor.php
- app/Domain/Submissions/SourceSandbox.php
- app/Http/Controllers/SourceExecutionController.php
- app/Jobs/ExecuteSourceCode.php
- config/source_sandbox.php
- database/migrations/2026_12_10_000012_add_source_code_analysis.php
- database/migrations/2026_12_10_000013_create_source_execution_runs.php
- tests/Feature/SourceCodeAssistantTest.php
- desktop/tests/source-code-review.mjs (dipakai ulang oleh QA web)
- scripts/run-source-sandbox-worker.ps1
- scripts/test-secure-vault-source.ps1
- scripts/test-secure-vault-http.ps1
- scripts/write-secure-vault-evidence.ps1
- docs/contoh/source-code-dummy/README.md, notes.py, test_notes.py
- docs/ST-DARI-SOURCE-CODE.md

Perubahan integrasi: SourceExtractor, LocalAssistant, StBatchAssistant, StAssistantController, StAiBatchController, FillStBatch, SuggestStField, AppServiceProvider, routes/web.php, panel AI JavaScript/Blade, halaman sumber/riwayat, konfigurasi upload PHP, README dan QA web.

## Perintah yang dijalankan

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-portable.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-secure-vault-source.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-secure-vault-http.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -SourceAi
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -SourceAi -SourceOnly -SourceArchive 'D:\1. Kuliah\0. PKL\ccgen\.runtime\reports\secure-vault-source.zip'

Tes terfokus memakai PHPUnit --filter SourceCodeAssistantTest dan --filter 'SourceCodeAssistantTest|StAiBatchTest|LocalStAssistantTest', pada SQLite :memory: dan storage pengujian D.

Build Vite serta migrasi MySQL 000012/000013 sudah dijalankan melalui scripts/run-web.ps1 -RebuildAssets -RequireAi.

## Artefak privat

Di .runtime/reports:

- secure-vault-source.zip: source yang dipaketkan dari snapshot; bukan direktori data pengguna.
- secure-vault-execution-evidence.txt: ringkasan perintah/HTTP yang benar-benar diperiksa, termasuk kegagalan, terikat hash arsip.
- secure-vault-source-qa.json dan secure-vault-source-index.json.
- source-code-ai.json untuk dummy; secure-vault-source-ai.json untuk hasil uji source asli apabila passed=true.
- source-code-regression-final.log, source-code-focused-final.log, source-code-citation-tests.log.
- secure-vault-source-browser-final.log dan web-browser-qa.json.

Output model yang ditolak disimpan hanya di storage privat ai-rejections untuk diagnostik, tidak sebagai usulan yang dapat diterapkan.

## Batas yang masih berlaku

Engine sandbox D belum tersedia, sehingga eksekusi container untuk ZIP belum diuji nyata dan belum boleh disebut siap. Jangan menyalakan flag konfigurasi tanpa provisioning dan verifikasi engine. Belum semua bahasa/jenis proyek didukung untuk eksekusi. Source dan test tidak menentukan seluruh asumsi lingkungan atau klaim ST; informasi yang belum terbukti tetap perlu diisi/ditinjau pengguna.
## Hasil akhir uji source asli

Uji scripts/test-web.ps1 -SourceAi -SourceOnly -SourceArchive ... selesai dengan exit code 0 pada 10 Desember 2026. Empat pemeriksaan browser lulus: login, unggah ZIP/cakupan/pemblokiran sandbox, inferensi Qwen dengan kutipan file/baris dan penerapan setelah review, lalu logout.

Laporan .runtime/reports/secure-vault-source-ai.json memiliki passed=true. Model mengisi satu kolom deskripsi produk dari source Secure Vault dan bukti pengujian yang diunggah. Isian TOE manual tetap utuh. Ini tidak berarti seluruh kolom ST sudah diisi atau semua klaim semantik telah diverifikasi; usulan tetap perlu penilaian manusia. Dokumen sumber yang dikutip pada uji ini termasuk README dalam ZIP.

Kegagalan kutipan sebelumnya didiagnosis sebagai teks kutipan yang tidak persis ada pada konteks yang diterima model. Skema kutipan literal kemudian diterapkan dan uji diulang sampai lulus. Artefak uji menggunakan database QA terpisah; tidak menambahkan nilai sintetis ke pengajuan kerja pengguna.