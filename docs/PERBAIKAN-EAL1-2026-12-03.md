# Perbaikan isi paket EAL1 — 3 Desember 2026

## Acuan

CC:2022 Revision 1, Part 5, bagian 4.4.2.1–4.4.2.5 dan Table 2 (halaman cetak 14–15):
https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART5R1.pdf

Perubahan mengikuti kutipan EAL1 yang diberikan pengguna. Metadata nama komponen menggunakan judul Table 2, termasuk ASE_REQ.1 “Stated security requirements”. Uraian overview/objectives merupakan ringkasan, bukan salinan normatif pengganti standar.

## Hasil implementasi

- Nama paket EAL1 — Functionally tested, tipe assurance package, dan limited ST ditampilkan di editor.
- Overview mencakup konteks penggunaan, SFR yang dinyatakan langsung, evaluasi TOE yang tersedia bagi pelanggan, pemeriksaan panduan, serta pengujian independen.
- Objectives mencakup analisis spesifikasi fungsional/interface dan SFR, pencarian kerentanan publik, pengujian fungsional/penetrasi independen, dan identifikasi unik TOE/dokumen. Kalimat identifikasi tidak diulang.
- Ketiga belas komponen baseline memiliki kelas, identifier dan judul lengkap di editor serta PDF.
- EAL1 tetap enam section dengan ASE_OBJ.1 dan ASE_REQ.1; threats/OSP/assumptions dan penurunan SFR melalui tujuan TOE tidak dijadikan alur wajib.
- Kolom lingkungan yang opsional dan kosong tidak dicetak sebagai kekurangan di PDF ketika security problem tidak didefinisikan. Kolom opsional yang telah diisi tetap dicetak dan disimpan.
- Snapshot baru cc2022-r1-eal1-form-3 digunakan untuk pengajuan EAL1 yang sebelumnya memakai v1/v2. Isi, revisi, dan riwayat draf tetap utuh, dengan audit perpindahan versi. Snapshot lama dipertahankan dan migrasi dapat dijalankan ulang tanpa menggandakan snapshot/audit.
- EAL2 tetap menggunakan v2 dengan tujuh section dan 19 komponen.

## File

Dibuat:

- config/st/eal1.php
- database/migrations/2026_12_03_000010_correct_eal1_package.php
- resources/views/components/ui/assurance-package.blade.php
- tests/Feature/Eal1PackageTest.php
- docs/PERBAIKAN-EAL1-2026-12-03.md

Diperbarui:

- resources/views/projects/structured.blade.php
- resources/views/documents/structured-pdf.blade.php
- tests/Feature/StAuthoringFieldsTest.php
- tests/Feature/FoundationConfigTest.php

## Perintah dan verifikasi

Seluruh perintah dijalankan dari D:\1. Kuliah\0. PKL\ccgen.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-portable.ps1

Hasil akhir: exit 0, 62 tes, 509 assertions; 60 lulus, 2 tes opt-in LLM langsung dilewati. Tes baru memeriksa paket limited ST, komponen, UI/PDF, pelestarian draf/riwayat, migrasi idempotent, dan pemisahan EAL2. Kesalahan kompilasi Blade dan assertion yang muncul pada percobaan awal telah diperbaiki sebelum penerapan.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-ai-panel-desktop-portable.ps1

Hasil: exit 0, 14 pemeriksaan desktop lulus menggunakan database QA terpisah. Termasuk login/logout, editor EAL1/EAL2, autosave, tabel, PDF, panel AI/upload dan pembatasan origin. Laporan: .runtime/reports/structured-smoke.json.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-portable.ps1

Hasil: exit 0. Snapshot database portable dibuat sebelum migrasi, migrasi 000010 berhasil, server siap di http://127.0.0.1:8088. Semua file perubahan, database, backup dan artefak pengujian berada di D. Tidak ada akses file drive C untuk pekerjaan ini.

## Penggunaan dan batasan

Muat ulang pengajuan EAL1, buka editor, lalu buka panel referensi paket di atas editor atau baseline SAR pada Security Requirements. Preview PDF memuat uraian paket pada Conformance Claims dan tabel komponen pada Security Requirements.

Ini memperbaiki isi referensi paket dan penyajian dokumen, bukan menyatakan produk telah tersertifikasi. Bukti evaluasi pendukung tetap dikelola terpisah. Validasi normatif penuh belum tersedia; download PDF final tetap terkunci dan preview tetap berstatus draf.
