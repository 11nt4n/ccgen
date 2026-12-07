# Migrasi CCGen ke web — 7 Desember 2026

## Hasil yang telah diverifikasi

- Aplikasi aktif pada http://127.0.0.1:8088/login melalui Laravel dan MySQL.
- Seluruh runtime, model, data, profil browser, cache aplikasi dan backup ditempatkan di D:\1. Kuliah\0. PKL\ccgen.
- Migrasi SQLite ke MySQL: 51 tabel diperiksa dengan jumlah baris dan hash isi yang dinormalisasi; 85 foreign key diperiksa.
- Akun, password hash, keanggotaan proyek dan APP_KEY dipertahankan. Login akun hasil migrasi, daftar pengajuan dan logout berhasil diuji melalui HTTP.
- Pemulihan backup SQL ke database terpisah: 51 tabel sesuai. Backup lengkap mencakup SQL, storage aplikasi, environment dan kunci.
- Startup, stop dan restart layanan berhasil. Launcher desktop/portable lama mengarah ke web setelah marker migrasi tersedia.
- Build Vite berhasil. Browser Chrome portable tersedia dan launcher membuka login memakai profil D.
- Suite otomatis: 71 tes, 735 assertions; 69 lulus, 2 tes live opt-in dilewati. Uji AI nyata dijalankan terpisah melalui browser.
- Regresi pembatasan permintaan: penyimpanan editor tidak menghabiskan jatah unggah AI; unggahan berlebih tetap ditolak.

## Perintah pengujian

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-portable.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\verify-web-migration.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -LiveAi
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\backup-web.ps1

Uji pemulihan menggunakan scripts/web-database.php restore-check pada snapshot SQL ke database baru. Build dilakukan melalui scripts/run-web.ps1 -RebuildAssets -RequireAi.

## File implementasi utama

- Launcher: Jalankan-CCGen-Web.ps1, Jalankan-CCGen-Web.cmd.
- Runtime: scripts/web-env.ps1, start-mysql-web.ps1, setup-web-runtime.ps1, WebRuntimeDownload.cs.
- Operasional: scripts/run-web.ps1, stop-web.ps1, open-web.ps1, web-database.php, backup-web.ps1.
- QA: scripts/test-web.ps1, test-web-browser.mjs, verify-web-migration.ps1; desktop/tests/dummy-prd-ai.mjs dipakai ulang tanpa dependensi desktop.
- Konfigurasi: compose.yaml, .env privat; launcher lama scripts/run.ps1, run-portable.ps1, stop-portable.ps1, run-desktop.ps1 disesuaikan.
- Perbaikan hasil QA: app/Providers/AppServiceProvider.php, routes/web.php, tests/Feature/StAiBatchTest.php.
- Panduan: README.md, docs/WEB-LOKAL.md, docs/ARSITEKTUR-WEB.md, docs/PANDUAN-UJI-AI-PRD-DUMMY.md, PANDUAN-PENGUJIAN.md.

## Bukti

Laporan migrasi, login dan restore berada di .runtime/web/reports. Hasil browser dan PRD dummy berada di .runtime/reports; periksa properti passed dan error. File laporan gagal pertama tetap disimpan untuk penelusuran.

## Batas hasil

Server PHP bawaan ditujukan untuk uji lokal. Deployment publik, domain, HTTPS dan kapasitas banyak pengguna belum diuji karena belum ada server instansi. Konfigurasi Docker disediakan, tetapi image belum dibangun dalam sesi migrasi ini. Data SQLite lama dipertahankan sebagai sumber pemulihan; pengguna bekerja melalui database MySQL baru.
## Hasil akhir uji browser dan model lokal

Pengujian scripts/test-web.ps1 -LiveAi selesai dengan exit code 0: 19 pemeriksaan lulus pada browser portable dan MySQL QA terpisah. Mencakup login/logout, EAL2 tujuh bagian dan 19 SAR, EAL1 13 komponen, tujuh formulir pendukung, autosave/reload, PDF, aktivasi pengajuan lama, serta panel AI.

PRD dummy menghasilkan empat usulan dengan nilai dan kutipan yang sesuai sumber. Usulan tidak mengubah draf sebelum ditinjau; penerapan tanpa konfirmasi ditolak. Penerapan melalui halaman paket berhasil, isian manual dipertahankan, dan hasil AI dapat diedit lalu tersimpan. Ketika bukti fungsi keamanan tidak tersedia, AI menghasilkan klarifikasi dengan nilai kosong tanpa mengarang fungsi, SFR atau klaim kesesuaian.

- Laporan browser: .runtime/reports/web-browser-qa.json (passed: true).
- Laporan AI: .runtime/reports/dummy-prd-ai-2026-12-07T07-53-02-617Z.json (passed: true).
- Empat kolom awal memerlukan sekitar 414 detik pada CPU. Inferensi lokal tetap memiliki jeda; hasil pengujian ini bukan jaminan akurasi untuk semua PRD.

Kegagalan awal unggah PRD berhasil diperbaiki dengan pembatasan terpisah per aksi dan proyek; pengujian penuh kemudian diulang sampai lulus.