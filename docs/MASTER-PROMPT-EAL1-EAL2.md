# Implementasi master prompt EAL1 / EAL2

Tanggal: 1 Desember 2026. Sumber permintaan: ../master-prompt-eal1-eal2.txt.

## Tahapan

Instruksi awal proyek meminta tahapan yang dapat diuji, bukan membangun semua fitur sekaligus. Dokumen baru menjadi backlog pengembangan. Tahap pertama ini menambahkan fondasi form dinamis, draf persisten dan draft PDF nyata. Ini **belum implementasi lengkap** seluruh master prompt, dan belum boleh digunakan untuk menerbitkan ST final siap pengajuan.

## Sumber normatif

Lima PDF resmi diunduh ke reference/cc2022-r1. manifest.json mencatat URL dan SHA-256. Identitas edisi/revisi kelima dokumen telah diperiksa. Pemeriksaan terarah mencakup Part 2 §5–7, Part 3 §9 ASE, Part 4 §4, dan Part 5 tabel 2–3 (halaman 15–16) untuk paket EAL. Katalog lengkap, seluruh teks element/operasi/dependency dan annex Part 2 **belum diimpor atau diverifikasi seluruhnya**. Penyimpanan PDF tidak dianggap sebagai persetujuan otomatis seluruh katalog.

- https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART1R1.pdf
- https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART2R1.pdf
- https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART3R1.pdf
- https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART4R1.pdf
- https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART5R1.pdf

Baseline 13 komponen EAL1 dan 19 komponen EAL2 sesuai tabel paket yang diperiksa. Daftar ini disimpan read-only dalam snapshot konfigurasi pengajuan, bukan hasil rekomendasi SFR. Tidak ada SFR generik otomatis untuk setiap produk. Dokumen CryptoSeal Server belum disediakan/diimpor; tidak ada klaim produk contoh yang disalin.

## Arsitektur tahap pertama

Laravel/MySQL, Vite/Tailwind dan aplikasi Tauri yang sudah ada dipertahankan. StructuredDraft menangani schema dan kelengkapan awal; StructuredDraftController menangani akses terotorisasi, autosave, posisi dan draft PDF. Renderer Dompdf berjalan di backend; remote resources, JavaScript dan inline PHP dimatikan. User input selalu di-escape. Hanya response preview PDF yang mengizinkan framing same-origin; halaman lain tetap DENY. Seluruh response private tetap no-store.

Config/st/v1.php adalah **kebijakan field aplikasi dengan anchor CC**, bukan salinan lengkap katalog resmi atau validasi kesesuaian normatif. Snapshot disimpan dalam st_form_versions dengan checksum. Schema menggunakan longText agar representasi JSON MySQL tidak mengubah checksum. Pengajuan menyimpan foreign key ke versi ini. Perubahan config di masa depan memerlukan versi baru; jangan mengedit snapshot pengajuan lama.

Tabel baru: st_form_versions, st_section_drafts, st_draft_history, st_editor_positions. Kolom aditif: projects.st_form_version_id dan toe_profiles.contact_person. Model proyek tetap dipakai sebagai submission ID; data lama tidak dipindahkan atau dihapus. Tidak menjalankan migrate:fresh.

## Fitur yang tersedia pada tahap ini

- Pilihan EAL1/EAL2; form baru default ke referensi CC:2022 Revision 1 yang memiliki konfigurasi.
- EAL1 enam section, ASE_OBJ.1 / ASE_REQ.1, tanpa SPD wajib. EAL2 tujuh section, ASE_SPD.1 / ASE_OBJ.2 / ASE_REQ.2.
- Field teks/tanggal/select dan tabel dinamis yang dapat ditambah/dihapus. Conditional fields PP, augmentation, ECD dan security problem. Jawaban parsial dapat disimpan, termasuk field yang dikosongkan.
- Navigasi section bebas, autosave debounce 1 detik, manual save, save and exit, save status, retry, warning saat keluar dengan perubahan belum tersimpan.
- Riwayat tiap revisi dan optimistic locking. HTTP 409 mempertahankan perubahan pada layar dan menolak overwrite. Tidak ada draft sensitif disimpan sebagai satu-satunya data dalam localStorage.
- Section terakhir disimpan per pengguna/pengajuan pada server. Reload dan login kembali memuat draf persisten.
- Konfirmasi perubahan EAL, penjelasan perubahan ASE dan penyimpanan data section yang tidak lagi berlaku. Perubahan tidak menghapus tabel/riwayat lama.
- Kelengkapan awal dihitung dari field wajib dan conditional yang berlaku; whitespace, placeholder, tanggal invalid dan tabel kosong tidak dianggap lengkap. Field opsional diabaikan. Hijau/checkmark berarti **field awal terisi**, bukan seluruh persyaratan CC terpenuhi.
- Live draft PDF A4 dari data tersimpan, cover, daftar isi section, nomor halaman, tabel dan referensi; watermark DRAFT — NOT FOR SUBMISSION. Data yang belum diisi ditampilkan sebagai [TO BE COMPLETED]. Native reader menyediakan navigasi halaman. Tombol refresh, zoom, fit width dan fullscreen tersedia.
- PDF final selalu terkunci pada versi form awal. Backend tetap memberikan 422 saat URL dipanggil langsung. Generator DOCX lama juga menolak pengajuan terstruktur, sehingga tidak menjadi jalur melewati validasi baru.
- Daftar tabel, tombol Detail, dokumen/review per pengajuan, sidebar garis tiga dan font Plus Jakarta Sans tetap dipertahankan. Draf lama memakai editor lama.

## Batasan dan tahap berikutnya

1. **Tahap 2, katalog dan rules:** import seluruh 11 kelas Part 2, hierarchy, element, operasi dan dependency OR/AND dengan provenance halaman. Reviewer memverifikasi hasil ekstraksi sebelum approved. Terapkan validasi rekursif dan rekomendasi yang harus dikonfirmasi developer.
2. **Tahap 3, keterlacakan:** tabel assets/agents/problems terstruktur penuh, matrix problem/objective/SFR/TSS, penilaian dependency justification, conformance PP/augmentation dan extended component yang benar-benar normatif. Saat ini input rationale masih teks dan tidak dibuktikan otomatis.
3. **Tahap 4, final document:** versioning artefak PDF, snapshot final, final completeness gate dari hasil validasi penuh, penamaan final, TOC dengan nomor halaman otomatis, list of tables/figures, diagram, pemecahan tabel besar, posisi halaman/zoom stabil lintas refresh, dan QA layout seluruh halaman. Draft saat ini belum memenuhi semua aturan formatting final.
4. **Tahap 5, lifecycle:** duplicate submission, dashboard lima status lengkap, sorting per kolom, evidence per SAR dengan pembedaan aktivitas evaluator/developer, seluruh CRUD linked records, dan integrasi AI lokal ke field terstruktur. Penghapusan item/operasi perlu mempertahankan riwayat dan meminta konfirmasi.
5. Field teknis tidak diterjemahkan otomatis; pengguna mengisi teks Inggris untuk draft Inggris. Review bahasa dan akurasi tetap diperlukan. File/diagram masih ditangani modul evidence lama; belum menjadi field diagram inline pada structured form.
6. API lama tetap menerima pengajuan tanpa paket untuk kompatibilitas draf lama. Pengajuan dinamis hanya aktif jika paket terhubung st_form_versions. Pilihan UI membatasi EAL1/EAL2. Penutupan jalur legacy harus melalui migrasi eksplisit setelah pengguna menyelesaikan/menyalin draft lama.
7. Layout desktop minimum 1200px dari permintaan sebelumnya dipertahankan. Tiga panel memiliki scroll horizontal pada jendela kecil; tab/drawer preview responsif masih backlog.

## Matriks acceptance master prompt

| Skenario | Status tahap pertama |
|---|---|
| 1 EAL selection | Struktur 6/7 dan baseline 13/19 tersedia |
| 2 Partial completion | Draf parsial dan navigasi bebas tersedia |
| 3 Draft persistence | Database dan reload/login kembali tersedia |
| 4 Autosave | Debounce, retry dan conflict protection tersedia |
| 5 Section indicator | Hanya kelengkapan field awal; validasi normatif belum lengkap |
| 6 Revalidation | Field conditional/required dihitung ulang |
| 7 Live PDF | PDF draft nyata dari data tersimpan tersedia; pagination-state lanjutan belum |
| 8 Dynamic SFR | Belum; katalog seluruh Part 2 dan operasi belum diimpor |
| 9 Download lock | Dikunci di frontend dan backend |
| 10 Final PDF | Belum; tidak boleh ditandai lulus |
| 11 Multiple submissions | Isolasi berdasarkan project ID tersedia |
| 12 Conditional fields | Applicable denominator tersedia pada schema awal |
| 13 Data integrity | EAL change dan revisi tersedia; SFR/objective/boundary rules belum lengkap |
| 14 Security | Gate project, CSRF, no-store, batas input dan akses PDF terotorisasi tersedia |

## Menjalankan

Buat pengajuan baru, pilih **CC:2022 Revision 1** dan EAL1/EAL2 dari paket yang terhubung konfigurasi. Buka Detail > Editor ST. Pengajuan lama tidak otomatis dikonversi; mengubah target ke konfigurasi baru memerlukan konfirmasi dan data lama tetap tersimpan terpisah.

```powershell
cd 'D:\1. Kuliah\0. PKL\ccgen'
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-desktop.ps1 -StartServer
```

## Pengujian

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test.ps1
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\smoke-desktop.ps1 -UiReview
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-structured-desktop.ps1
```

Tes terakhir membuat container QA sementara pada 127.0.0.1:8089 dengan SQLite terpisah dalam .runtime/structured-qa-*. Container dihapus setelah tes; database/report dipertahankan di D untuk audit. Tidak ada produk contoh ditambahkan ke MySQL kerja. Server QA memakai kredensial demo lokal tanpa mencetaknya. Native debug port hanya aktif pada proses tes terisolasi. Hasil integrasi structured disimpan di .runtime/reports/structured-smoke.json.
## Inventaris file

| Area | File |
|---|---|
| Permintaan dan sumber | master-prompt-eal1-eal2.txt; reference/cc2022-r1/CC2022PART1R1.pdf s.d. CC2022PART5R1.pdf; reference/cc2022-r1/manifest.json |
| Schema dan data | config/st/v1.php; database/migrations/2026_12_01_000006_create_structured_submission_drafts.php; app/Domain/Submissions/StructuredDraft.php |
| HTTP dan integrasi | app/Http/Controllers/StructuredDraftController.php; ProjectController.php; WorkbenchController.php; DocumentController.php; AiController.php; app/Http/Middleware/PrivateResponses.php; routes/web.php |
| Model/presentasi | app/Models/Project.php; ToeProfile.php; app/Support/WorkspacePresentation.php |
| UI dan PDF | resources/views/projects/structured.blade.php; projects/form.blade.php; projects/documents.blade.php; projects/index.blade.php; projects/overview.blade.php; components/ui/project-card.blade.php; components/ui/project-tabs.blade.php; components/layouts/app.blade.php; documents/structured-pdf.blade.php; resources/js/structured-editor.js; resources/js/app.js; resources/css/app.css |
| Dependency | composer.json; composer.lock (Dompdf 3.1.6 dan pembaruan Symfony terkait audit) |
| Tes | tests/Feature/StructuredDraftTest.php; tests/Feature/FoundationConfigTest.php; desktop/tests/structured-review.mjs; desktop/tests/smoke.mjs; scripts/smoke-desktop.ps1; scripts/test-structured-desktop.ps1 |
| Dokumentasi | docs/MASTER-PROMPT-EAL1-EAL2.md; README.md; PANDUAN-PENGUJIAN.md |
## Hasil verifikasi tahap pertama

- Build Vite dan image app/worker berhasil.
- Perintah backend yang dijalankan sebelum deployment:
  docker compose -f compose.yaml run --rm --no-deps -T -e APP_ENV=testing -e CACHE_STORE=array -e SESSION_DRIVER=array -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test --compact
- Hasil backend: **36 tes lulus, 278 assertions**, termasuk 8 tes StructuredDraftTest. Pengujian awal menemukan blank input Laravel dikonversi null; normalisasi telah diperbaiki dan seluruh tes diulang sampai lulus.
- PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-structured-desktop.ps1: **12 pemeriksaan lulus**, database SQLite terisolasi. Dua pengajuan QA EAL1/EAL2 tidak masuk database kerja.
- PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\smoke-desktop.ps1 -UiReview: **16 pemeriksaan lulus** pada backend MySQL lokal setelah deployment, meliputi regresi daftar tabel, Detail, dokumen, editor lama dan sidebar.
- Deployment lokal: docker compose up -d --no-deps --force-recreate app worker; docker compose exec -T app php artisan migrate --force. Migrasi aditif berhasil pada MySQL, tanpa refresh/reset data.
- Checksum kedua schema valid pada MySQL nyata. Jumlah pengajuan kerja tetap 3; pengajuan dengan prefix ISOLATED QA di MySQL: 0. Pengajuan lama tidak dikonversi otomatis.
- composer audit --format=summary: **tidak ada advisori keamanan** setelah pembaruan Symfony kompatibel. Audit ini bukan pengganti penetration test.
- GET http://127.0.0.1:8088/login: HTTP 200. MySQL dan Redis healthy; app dan worker Up.
- Screenshot ditinjau: .runtime/reports/structured-eal1-editor.png, structured-eal2-editor.png dan structured-eal2-preview.png. Input tidak menimpa panel preview; PDF nyata menampilkan watermark dan page count di pembaca native. Contoh EAL2 QA menghasilkan 11 halaman.
- Laporan JSON: .runtime/reports/structured-smoke.json, desktop-smoke.json, desktop-windows.json.

**Belum ada klaim bahwa seluruh master prompt selesai atau bahwa semua acceptance criteria sudah lulus.** Tahap berikutnya wajib menyelesaikan katalog/operasi/dependency, mapping dan validasi normatif sebelum final PDF dapat diaktifkan.
## Integrasi langsung ke aplikasi ccgen

Pengajuan baru dari form aplikasi sekarang menyertakan editor_mode=structured. Standar dan paket yang ditawarkan dibatasi pada konfigurasi yang tersedia. EAL wajib dipilih; endpoint menolak pengajuan structured tanpa paket atau dengan paket lama yang tidak memiliki konfigurasi. Setelah tersimpan, aplikasi langsung membuka Editor ST dengan autosave dan PDF preview.

Untuk pengajuan lama: Pengajuan ST > Detail > Gunakan editor dinamis EAL1/EAL2 > pilih EAL > centang konfirmasi > Aktifkan editor & PDF preview. Activasi memerlukan izin update dan dijalankan dalam transaksi dengan project lock. Permintaan berulang dengan konfigurasi yang sama idempotent; konfigurasi berbeda ditolak 409 dan harus memakai alur perubahan EAL. Aktivasi tidak dijalankan otomatis terhadap pengajuan kerja.

Profil TOE disalin sebagai field awal. Form_answers, SFR, evidence dan artefak lama tidak dihapus. Bab lama ditampilkan dalam panel Referensi isian editor lama dengan HTML escaping dan tidak otomatis dianggap sebagai kelengkapan atau klaim pada form baru. Audit aktivasi mencatat target sebelumnya dan penanda pelestarian data. PDF final tetap terkunci sesuai batas tahap pertama.

File baru: app/Http/Controllers/ActivateStructuredDraftController.php; tests/Feature/StructuredActivationTest.php. File diubah: app/Http/Controllers/ProjectController.php; StructuredDraftController.php; resources/views/projects/form.blade.php; overview.blade.php; structured.blade.php; routes/web.php; desktop/tests/structured-review.mjs.
### Hasil integrasi aplikasi

- Sebelum deployment, image integrasi lulus **40 tes backend (320 assertions)** dan **13 pemeriksaan structured desktop QA**, termasuk aktivasi melalui Detail dan pelestarian bab lama. Produk QA hanya berada pada SQLite terisolasi.
- Deployment terakhir berhasil: docker compose up -d --no-deps --force-recreate app worker; php artisan migrate --force melaporkan Nothing to migrate; login HTTP 200.
- Setelah deployment, scripts/smoke-desktop.ps1 -UiReview lulus **16 pemeriksaan regresi desktop** pada backend lokal, termasuk tabel pengajuan, Detail menuju dokumen/review, editor lama, sidebar, font, isolasi native dan logout.
- Tidak ada pengajuan kerja yang dikonversi otomatis. Pengguna yang berhak dapat membuka Detail, memilih konfigurasi EAL dan mengonfirmasi aktivasi. Pengajuan baru dari form aplikasi langsung memakai editor dinamis.
- Tidak perlu membangun ulang installer native untuk perubahan ini: aplikasi desktop memuat UI dari backend lokal yang telah diperbarui. Tutup/buka ulang CCGen untuk memuat halaman terbaru.
- PDF final tetap terkunci; integrasi ini tidak menyatakan seluruh master prompt atau validasi normatif sudah selesai.