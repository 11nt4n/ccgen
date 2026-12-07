# Isian Security Target EAL1 / EAL2 — form v2

Implementasi di D:\1. Kuliah\0. PKL\ccgen.

Akses: Pengajuan ST → Detail → editor ST. Untuk pengajuan lama, aktifkan editor dinamis pada Detail terlebih dahulu.

## Area isian

1. ST Introduction: identitas ST dan TOE, riwayat revisi, istilah, overview, penggunaan, pengguna, lingkungan, batas fisik/logis, antarmuka, panduan, konfigurasi evaluasi, inventaris TOE dan non-TOE.
2. Conformance Claims: versi CC dan errata, Part 2/3, PP/configuration/module, konsistensi klaim, assurance/functional packages, augmentation, EM/EA dan rationale perluasan assurance.
3. Security Problem Definition (EAL2): aset, agen ancaman, threats, OSP, assumptions dan justifikasi ketidakberlakuan.
4. Security Objectives: tujuan lingkungan untuk EAL1; tujuan TOE, lingkungan dan matriks problem→objective untuk EAL2. Informasi problem dan rationale langsung tersedia secara opsional pada EAL1.
5. Extended Components: pilihan keberlakuan, family, hierarchy, dependency, element, operasi, management, audit dan pertimbangan evaluasi.
6. Security Requirements: istilah; daftar SFR; seluruh element yang diinstansiasi; assignment, selection, refinement, iteration; dependency; baseline SAR; pernyataan SAR global; tambahan SAR; rationale pemilihan dan konsistensi; matriks SFR→objective EAL2 / rationale langsung EAL1.
7. TOE Summary Specification: mekanisme dan perilaku fungsi keamanan, referensi bukti, matriks seluruh SFR→TSS dan konsistensi deskripsi TOE.

EAL1 memiliki enam bagian utama (tanpa ASE_SPD.1); EAL2 tujuh. Baseline assurance tetap 13 dan 19 komponen sesuai CC:2022 Part 5.

## Penyimpanan dan batas implementasi

- Form v1 tetap disimpan utuh sebagai snapshot. Migration 000007 membuat v2 dan memindahkan referensi pengajuan aktif tanpa menghapus nilai, revisi atau riwayat.
- Kolom baru mengikuti autosave, kontrol akses proyek, validasi bentuk data, optimistic revision dan preview PDF yang sama.
- SFR diisi manual berdasarkan sumber resmi dan fungsi TOE; belum ada katalog Part 2 terverifikasi yang dapat dipilih otomatis.
- Kelengkapan field bukan validasi normatif. Dependency, operasi, cakupan dan konsistensi belum diverifikasi otomatis. Final PDF tetap terkunci.
- Form ini mencakup single-assurance ST EAL1/EAL2. Multi-assurance, tuntutan PP tertentu, interpretasi dan aturan skema dapat memerlukan perluasan.
- Bukti ADV/AGD/ALC/ATE/AVA dikelola sebagai bukti evaluasi terpisah; bukan seluruhnya bab ST.
- Jangan menyalin klaim keamanan SG-KMS untuk produk lain.

Sumber: https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART3R1.pdf (§9 ASE)
dan https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART5R1.pdf (baseline EAL1/EAL2).

## Verifikasi

Docker image app dan worker berhasil dibangun.
Laravel: 41 tests passed, 356 assertions (SQLite terisolasi).
Pengujian baru: form v2 dipilih, isian SFR tersimpan dan muncul pada editor, preview PDF berhasil, final tetap terkunci.Desktop: 13 pemeriksaan lulus melalui scripts/test-structured-desktop.ps1. Deploy app/worker dan migration 000007 berhasil; GET /login HTTP 200.
