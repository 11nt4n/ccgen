# Penyatuan paket EAL1

Tanggal: 3 Desember 2026
Direktori: D:\1. Kuliah\0. PKL\ccgen

## Hasil

EAL1 kini menggunakan satu paket dengan navigasi lengkap 13 komponen. Tab Editor ST EAL1 yang sebelumnya tampil bersamaan dengan Paket EAL1 dihapus dari navigasi proyek. Daftar enam menu ASE dan kelompok tujuh menu pendukung diganti dengan satu daftar 13 komponen mengikuti urutan tabel paket. Tampilan paket dan editor komponen ASE menggunakan komponen navigasi yang sama.

Pembuatan dan aktivasi pengajuan EAL1 menuju halaman paket lengkap. Tautan lanjutkan pada detail, daftar pengajuan, kartu proyek, dan halaman dokumen juga menuju paket lengkap. Pemilihan awal paket adalah ASE_INT.1. EAL2 tetap memakai alurnya sendiri.

Enam bagian isi ST tetap menjadi bagian ASE dalam paket 13 komponen. Isian, lampiran, revisi, riwayat dan snapshot terdahulu dipertahankan untuk menjaga dokumen pengguna; tidak ada penghapusan data pengajuan atau perubahan bentuk isi ST menjadi 13 bab. Endpoint editor sebelumnya tetap dapat digunakan dan kini menampilkan navigasi 13 komponen yang sama.

## File

Dibuat:

- resources/views/components/ui/eal1-navigation.blade.php
- docs/PENYATUAN-PAKET-EAL1.md

Diperbarui:

- app/Models/Project.php
- app/Http/Controllers/ProjectController.php
- app/Http/Controllers/ActivateStructuredDraftController.php
- app/Http/Controllers/Eal1AssuranceController.php
- resources/views/components/ui/project-tabs.blade.php
- resources/views/components/ui/project-card.blade.php
- resources/views/projects/structured.blade.php
- resources/views/projects/assurance.blade.php
- resources/views/projects/overview.blade.php
- resources/views/projects/index.blade.php
- resources/views/projects/documents.blade.php
- tests/Feature/Eal1AssuranceTest.php
- tests/Feature/StructuredActivationTest.php
- desktop/tests/structured-review.mjs

## Pengujian

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-portable.ps1

Hasil akhir: exit 0; 70 tes, 694 assertions, 68 lulus dan 2 tes opt-in LLM langsung dilewati. Termasuk pemeriksaan satu tab paket, 13 item navigasi pada kedua layar, arah pengajuan EAL1 baru, simpan form, riwayat dan PDF. Database menggunakan SQLite memory dan storage uji di D.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-ai-panel-desktop-portable.ps1

Hasil: exit 0; 16 pemeriksaan desktop lulus memakai database/profil QA terpisah. Alur pembuatan baru EAL1 membuka paket; editor memiliki 13 item navigasi dan satu tab Paket EAL1 tanpa tab Editor ST duplikat. Ketujuh form bukti diuji tambah baris, simpan, muat ulang dan PDF.

Laporan: .runtime/reports/structured-smoke.json. Screenshot editor: .runtime/reports/structured-eal1-editor.png. Screenshot tersebut diambil sebelum penyesuaian kecil judul halaman dan tautan lanjutan terakhir; susunan navigasi 13 komponennya sudah sesuai.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-portable.ps1

Hasil: exit 0; snapshot database dibuat; tidak ada migrasi baru; server lokal siap di http://127.0.0.1:8088. Perubahan ini berupa PHP/Blade dan tidak memerlukan build ulang JavaScript atau executable. Muat ulang jendela aplikasi untuk memperoleh navigasi terbaru.

Seluruh perubahan dan artefak kerja berada di D. File drive C tidak diakses untuk pekerjaan ini.
