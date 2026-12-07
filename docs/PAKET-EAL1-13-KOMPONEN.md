# Paket evaluasi EAL1: seluruh 13 komponen

Tanggal: 3 Desember 2026
Lokasi: D:\1. Kuliah\0. PKL\ccgen

## Perubahan ruang lingkup

Sebelumnya editor menampung enam bagian ASE pada limited ST, sedangkan komponen lainnya hanya disebut dalam daftar baseline SAR. Kini setiap pengajuan EAL1 mempunyai halaman Paket EAL1 · 13 komponen, dengan form bukti pendukung, lampiran privat, catatan reviewer, progres isian, dan riwayat. Keenam bagian ST tetap menggunakan data editor yang sama.

Nama paket, tipe, overview, objectives, dan tabel komponen dari bagian 4.4.2 Part 5 tetap tersedia pada panel referensi serta PDF dossier. Kalimat identifikasi unik yang berulang dalam kutipan pengguna hanya ditampilkan sekali.

## Akses

1. Buka Pengajuan ST dan Detail pengajuan EAL1.
2. Pilih Paket EAL1 · 13 komponen. Dari editor, tombol Seluruh 13 komponen EAL1 dan tujuh menu pendukung juga menuju halaman ini.
3. Pilih komponen, isi form dan tabel, lalu simpan. Tombol Tambah baris/Hapus tersedia untuk tabel. Isian parsial boleh disimpan.
4. Unggah PDF/PNG/JPEG di Bukti pendukung, kembali ke komponen, pilih lampiran, lalu simpan.
5. Pemilik/admin proyek dapat menugaskan akun terdaftar lewat Tugaskan reviewer pengajuan. Penugasan memberi akses ke dokumen pengajuan tersebut; peran anggota yang sudah ada tidak diganti secara diam-diam.
6. Reviewer yang berbeda dari pembuat pengajuan dapat mengisi catatan pemeriksaan, hasil pengujian independen dan survei kerentanan. Ini merupakan pencatatan internal berbasis bukti, bukan pengesahan kompetensi atau status laboratorium.
7. Preview PDF paket evaluasi menghasilkan dossier yang mencakup isi ST, bukti pendukung, catatan review dan identitas/hash lampiran. Preview dokumen ST tetap terpisah.

## Pemetaan menu

| Komponen | Isian yang tersedia |
|---|---|
| ADV_FSP.1 | Identitas dokumen/TOE, inventaris TSFI, kategori interface, tujuan/cara penggunaan/parameter, non-interference rationale dan pemetaan SFR–TSFI |
| AGD_OPE.1 | Panduan per peran, fungsi/hak/peringatan, penggunaan interface, parameter aman, respons kejadian, mode/kegagalan/pemulihan, kontrol OE dan kejelasan panduan |
| AGD_PRE.1 | Penerimaan TOE, pemeriksaan identitas/integritas, prasyarat, langkah instalasi dan persiapan lingkungan, verifikasi; catatan penerapan prosedur oleh reviewer |
| ALC_CMC.1 | Referensi unik TOE, lokasi label/UI/command, cara memeriksa identitas |
| ALC_CMS.1 | Daftar konfigurasi TOE dan bukti evaluasi: ID unik, jenis, nama, versi, lokasi dan SAR terkait; tinjauan cakupan |
| ASE_CCL.1 | Editor Conformance Claims yang ada, lampiran dan catatan review |
| ASE_ECD.1 | Editor Extended Components Definition yang ada, lampiran dan catatan review |
| ASE_INT.1 | Editor ST Introduction yang ada, lampiran dan catatan review |
| ASE_OBJ.1 | Editor tujuan lingkungan operasional yang ada, lampiran dan catatan review |
| ASE_REQ.1 | Editor Stated Security Requirements yang ada, lampiran dan catatan review |
| ASE_TSS.1 | Editor TOE Summary Specification yang ada, lampiran dan catatan review |
| ATE_IND.1 | Identitas/kelayakan TOE, lingkungan/alat/prasyarat dan akses uji; reviewer mencatat rencana, SFR/TSFI, tujuan, langkah, hasil yang diharapkan/aktual, log dan ringkasan uji independen |
| AVA_VAN.1 | TOE dan konfigurasi lingkungan uji; reviewer mencatat pencarian publik, sumber/query/tanggal/hasil, kandidat kerentanan dan relevansinya, kondisi serangan, pengujian penetrasi, bukti aktual serta kesimpulan dengan potensi serangan Basic |

Semua komponen mempunyai lampiran dan catatan pemeriksaan (identitas reviewer, tanggal, temuan, tindak lanjut, status pencatatan). Status pencatatan tidak berarti sertifikasi lulus. Field bertanda bintang adalah kebijakan kelengkapan form aplikasi; bukan validator normatif otomatis.

## Keamanan dan data

- Draf bukti terpisah dari st_section_drafts: st_assurance_drafts dan st_assurance_history.
- Simpan memakai transaksi, kunci proyek dan revisi optimistis; konflik 409 mempertahankan teks di form untuk disalin.
- Field/kolom tak dikenal, nilai terlalu besar, dan lampiran proyek lain ditolak.
- Hak pengembang dan reviewer dipisahkan di server; reviewer tidak dapat menimpa isian pengembang. Pembuat pengajuan tidak dapat mencatat review sendiri, termasuk ketika memiliki peran admin.
- File privat tetap melewati pemeriksaan keanggotaan dan SHA-256 saat diunduh. Reviewer kini dapat mengunggah bukti ke proyek yang boleh direview.
- Penugasan reviewer dan penyimpanan bukti dicatat pada audit; riwayat menyimpan nilai serta pelakunya.
- Rate limiter terpisah untuk simpan/PDF/penugasan reviewer per pengguna dan proyek. Error 429 yang ditemukan saat pengujian desktop telah diperbaiki dan diuji regresi.
- EAL2 tidak memperoleh form EAL1; permintaan langsung ditolak. Isian ST lama tidak dipindahkan/dihapus.
- Tidak ada penggunaan API AI eksternal. Bantuan AI yang sudah ada tetap untuk isian ST; hasil pengujian/evaluasi tidak dibuat otomatis oleh model.

## Berkas

Dibuat:

- config/st/eal1-evidence.php
- database/migrations/2026_12_03_000011_create_eal1_assurance_drafts.php
- app/Domain/Submissions/Eal1Assurance.php
- app/Http/Controllers/Eal1AssuranceController.php
- resources/views/projects/assurance.blade.php
- resources/views/components/ui/assurance-fields.blade.php
- resources/views/documents/assurance-pdf.blade.php
- resources/views/documents/assurance-value.blade.php
- resources/js/eal1-assurance.js
- tests/Feature/Eal1AssuranceTest.php
- docs/PAKET-EAL1-13-KOMPONEN.md

Diperbarui:

- routes/web.php
- app/Providers/AppServiceProvider.php
- app/Http/Controllers/EvidenceController.php
- app/Http/Controllers/StructuredDraftController.php
- resources/views/components/ui/project-tabs.blade.php
- resources/views/projects/structured.blade.php
- resources/views/projects/evidence.blade.php
- resources/js/app.js
- resources/css/app.css
- desktop/tests/structured-review.mjs
- public/build/manifest.json dan aset JS/CSS hasil build

## Pengujian dan penerapan

Semua dijalankan dari direktori proyek di D:

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-portable.ps1

Hasil akhir: exit 0; 69 tes, 680 assertions; 67 lulus dan 2 tes opt-in LLM langsung dilewati. Tujuh tes baru mencakup akses seluruh 13 komponen, simpan tujuh form pendukung, pemisahan data ST, ekspor PDF, RBAC, XSS escaping, lampiran lintas proyek, riwayat/revisi, penugasan reviewer dan regresi 429.

    Set-ExecutionPolicy -Scope Process Bypass -Force
    . ./scripts/desktop-env.ps1
    & $nodeExecutable $npmCli run build

Build Vite selesai, exit 0. Node, npm config/cache dan output berada di D.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-ai-panel-desktop-portable.ps1

Hasil akhir: 16 pemeriksaan desktop lulus. Pengujian menambah baris, mengisi, menyimpan dan memuat ulang seluruh tujuh form pendukung EAL1 melalui WebView nyata, lalu membuka PDF dossier. Database dan profil QA terpisah dari data pengguna. Laporan dan screenshot disimpan di .runtime/reports/structured-smoke.json, eal1-assurance-functional.png, dan eal1-assurance-vulnerability.png.

    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-portable.ps1

Hasil: exit 0. Snapshot database dibuat sebelum migrasi 000011; migrasi berhasil; aplikasi lokal siap di http://127.0.0.1:8088. Tidak ada data contoh pengujian yang dimasukkan ke pengajuan asli. Semua perubahan dan artefak pekerjaan ini berada di D; tidak ada akses file drive C.

## Sumber dan batasan

- CC:2022 Revision 1 Part 5 §4.4.2, Table 2: https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART5R1.pdf
- CC:2022 Revision 1 Part 3: https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART3R1.pdf

Form merupakan sarana authoring dan pengumpulan bukti dengan rujukan komponen. Tersedianya seluruh 13 menu tidak menyatakan bahwa seluruh elemen normatif/CEM telah diverifikasi otomatis, atau bahwa bukti yang diisi benar dan cukup. Evaluasi independen serta keputusan sertifikasi tetap memerlukan proses dan bukti yang sah. Preview dossier/ST tetap berstatus draf, dan PDF final ST tetap mengikuti penguncian validasi yang ada.
