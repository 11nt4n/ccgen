# Hasil pengujian EAL1 — 3 Desember 2026

## Hasil

- Suite terfokus: 13 tes lulus, 174 assertions, exit 0.
- Pemeriksaan integrasi desktop: 14 pemeriksaan lulus, exit 0.
- Tidak ditemukan kegagalan pada cakupan yang dijalankan. Tidak ada perubahan kode aplikasi untuk pengujian ini.
- Pengujian menggunakan SQLite memory serta database/profil desktop QA terpisah di D. Database pengajuan pengguna tidak dimigrasi, direset, atau diisi data uji.

## Cakupan

1. Pembuatan pengajuan dan pemilihan snapshot EAL1 terbaru.
2. Limited ST: enam section, ASE_OBJ.1, ASE_REQ.1, tanpa section SPD atau tujuan TOE yang diwajibkan.
3. Kesesuaian 13 identifier baseline dengan Table 2 dan penyajian metadata paket di editor/PDF.
4. Penyimpanan tabel dan isian, autosave, navigasi bebas, serta penolakan revisi lama.
5. Field kondisional dan progres; kolom lingkungan opsional tidak dihitung wajib jika tidak berlaku.
6. Migrasi mempertahankan isian/revisi/riwayat dan tidak menggandakan snapshot/audit saat diulang.
7. Preview benar-benar PDF; cache berubah setelah isian diedit; akses pengguna lain ditolak.
8. Pemisahan dokumen dan regresi EAL2 sebagai pembanding.
9. Login/logout desktop, panel AI/upload, pembatasan origin dan cache privat.

## Perintah yang dijalankan

Dari D:\1. Kuliah\0. PKL\ccgen, suite PHP dijalankan setelah memuat scripts/portable-env.ps1 dan mengatur APP_ENV=testing, DB_CONNECTION=sqlite, DB_DATABASE=:memory:, CACHE_STORE=array, SESSION_DRIVER=array, QUEUE_CONNECTION=sync, AI_ENABLED=false, kedua pengujian LLM opt-in dinonaktifkan, serta LARAVEL_STORAGE_PATH ke direktori uji baru di D:

    & $phpExecutable -d max_execution_time=0 vendor/phpunit/phpunit/phpunit --filter 'Eal1PackageTest|StructuredDraftTest|StAuthoringFieldsTest' --testdox --log-junit $report

Jangan menjalankan PHPUnit dengan environment database kerja. Untuk menjalankan suite umum dengan isolasi otomatis, gunakan scripts/test-portable.ps1.

Pemeriksaan desktop:

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-ai-panel-desktop-portable.ps1

## Artefak

- .runtime/reports/eal1-tests-20261203-101940.xml
- .runtime/reports/eal1-desktop-20261203-101940.json

## Batas hasil

Ini merupakan pengujian perangkat lunak dan alur penyusunan ST. Hasilnya bukan evaluasi/sertifikasi produk EAL1 dan bukan validasi penuh semua isi normatif dokumen. PDF final tetap terkunci sesuai batas implementasi; preview draf berfungsi. Inferensi LLM langsung tidak dijalankan pada sesi ini.
