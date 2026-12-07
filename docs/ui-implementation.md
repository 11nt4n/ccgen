# Implementasi UI/UX ST Workspace

## Sumber dan cakupan

Desain berasal dari `design-reference.html` yang disalin dari satu lampiran dengan izin pengguna. Semua pekerjaan implementasi, aset, build dan bukti pengujian berada di `D:\1. Kuliah\0. PKL\ccgen`.

Tampilan mencakup login, lupa/reset kata sandi, dashboard semua peran, daftar pengajuan, form bertahap, detail pengajuan, editor tujuh bab, bukti, dokumen/versi/review, bantuan AI, katalog CC dan pembaruan/audit.

Semua teks menggunakan Arial dengan jarak huruf normal. Warna dan permukaan mengikuti referensi: aksen #7BADE9, primary #296198, background #faf8ff, kartu putih dan surface #f2f3ff. Ikon SVG dan logo memakai aset lokal; aplikasi tidak memerlukan Google Fonts, Tailwind CDN atau gambar eksternal untuk tampil.

## Interaksi dan data nyata

- Sidebar tetap di samping pada semua ukuran jendela; tanpa navigasi bawah atau drawer mobile.
- Daftar pengajuan mempunyai pencarian, filter status/target EAL, urutan dan pagination.
- Form terdiri dari identitas, profil TOE, standar/EAL dan ringkasan. Data disimpan ke backend setelah validasi.
- Standar dan paket EAL harus disetujui; paket harus berasal dari standar yang dipilih. SFR harus memakai standar target yang sama. Memilih EAL tidak menambahkan SFR otomatis.
- Progres dihitung dari jumlah bab tersimpan dan berisi konten, bukan keputusan sertifikasi.
- Editor mempertahankan bab aktif setelah penyimpanan. Saran AI tetap opsional dan memerlukan review.
- Dokumen menggunakan snapshot, unduhan privat, versi, SHA256 serta keputusan review yang sudah tersedia.
- Pembaruan/audit dibatasi berdasarkan izin audit proyek, bukan hanya peran admin global.
- Angka, komentar, status dan timeline menggunakan data aplikasi. Simulasi SSO, SmartCard, VPN dan klaim CCRA dalam HTML contoh tidak ditampilkan sebagai layanan aktif.

## File utama

Dibuat:

- `app/Http/Controllers/WorkspaceController.php`
- `app/Support/WorkspacePresentation.php`
- `database/migrations/2026_11_30_000005_add_project_assurance_target.php`
- `resources/views/projects/index.blade.php`
- `resources/views/documents/index.blade.php`
- `resources/views/updates/index.blade.php`
- `resources/views/components/ui/{icon,status,empty,project-card,project-tabs}.blade.php`
- `tests/Feature/WorkspaceUiTest.php`
- `desktop/tests/ui-review.mjs`
- `docs/ui-implementation.md`

Diperbarui:

- `resources/css/app.css`, `resources/js/app.js`
- Layout app/admin, seluruh alur autentikasi dan branding TKSS
- Dashboard, komponen Livewire daftar proyek, form/ringkasan/editor proyek
- Katalog, dokumen, review, bukti, AI dan audit
- DashboardController, ProjectController, WorkbenchController, model Project, ProjectsIndex dan routes/web.php
- Tes AuthTest, ReviewTest, WorkbenchTest; skrip smoke desktop dan panduan pengujian

## Migrasi kompatibilitas

Database lokal sudah memiliki kolom standard_id/eal_package_id. Migrasi memeriksa keberadaan kolom sebelum menambahkannya, sehingga juga bekerja pada database baru. Rollback migrasi ini mempertahankan kolom agar pilihan target yang mungkin sudah ada sebelumnya tidak terhapus. Tidak ada migrate:fresh atau penghapusan data MySQL.

## Menjalankan dan memperbarui

```powershell
cd 'D:\1. Kuliah\0. PKL\ccgen'
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run.ps1
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-desktop.ps1
```

Perubahan UI disajikan Laravel, sehingga installer Tauri yang sudah ada dapat menampilkan UI baru tanpa build ulang native. Buka ulang aplikasi setelah backend diperbarui.

## Pengujian

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test.ps1
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\smoke-desktop.ps1 -UiReview
```

`-UiReview` memeriksa halaman pada desktop serta jendela 800px dan 390px, Arial, jarak huruf, kolom desktop, sidebar tetap aktif, wizard dan pencarian. Kredensial demo dibaca secara lokal dan tidak dicetak. Tes UI tidak menyimpan pengajuan uji pada database kerja. Pengujian Laravel menggunakan SQLite dalam memori.

Screenshot disimpan pada `.runtime/reports/ui-desktop-*.png`, `ui-desktop-narrow-*.png` dan `desktop-login.png`. Hasil integrasi tercatat pada `.runtime/reports/desktop-smoke.json`; pemeriksaan jendela nyata pada `desktop-windows.json`.
## Hasil verifikasi sebelum perubahan desktop — 30 November 2026

- Build Vite di Docker berhasil; backend dan worker berjalan.
- `scripts/test.ps1`: 28 tes lulus, 182 assertions.
- `scripts/smoke-desktop.ps1 -UiReview`: 13 pemeriksaan lulus, termasuk 12 halaman workspace pada desktop dan mobile 390px, login mobile, ikon dan toggle password, wizard, pencarian, perpindahan bab, pembatasan native dan logout.
- Halaman review dokumen terotorisasi dan repositori dengan artefak diuji melalui Laravel. Akun tanpa izin tetap mendapat 403.
- Window probe: hanya CCGen - ST Workspace terlihat pada startup normal; menutupnya mengakhiri aplikasi.
- Screenshot login, dashboard, form dan editor desktop/mobile ditinjau; ikon input login sudah diperbaiki.

## Seluruh halaman memakai desktop view - 30 November 2026

- Lebar minimum halaman 1.200 px, termasuk login. Pada jendela lebih kecil, gunakan gulir horizontal; halaman tidak beralih ke layout mobile. Zoom browser tetap tersedia.
- Sidebar tetap 248 px dan dapat digulir vertikal bila tinggi jendela kecil. Navigasi bawah, tombol hamburger, drawer dan handler JavaScript mobile dihapus.
- Grid kartu, formulir, katalog dan editor mempertahankan jumlah kolom desktop. Font tetap Arial dengan jarak huruf normal.
- File diubah: resources/css/app.css, resources/js/app.js, resources/views/components/layouts/app.blade.php, resources/views/catalog/index.blade.php, resources/views/projects/workbench.blade.php, desktop/tests/smoke.mjs, desktop/tests/ui-review.mjs, README.md, PANDUAN-PENGUJIAN.md dan dokumen ini.
- scripts/run.ps1 berhasil membangun Vite/image Docker dan menjalankan backend; tidak ada migrasi baru.
- scripts/test.ps1: 28 tes lulus, 182 assertions.
- scripts/smoke-desktop.ps1 -UiReview: 13 pemeriksaan lulus. Seluruh 12 halaman workspace diperiksa pada desktop normal, 800 px dan 390 px: canvas minimum, sidebar aktif dan kolom tetap desktop, tanpa kontrol mobile. Login, wizard, pencarian, editor, pembatasan native dan logout juga lulus.
- Screenshot dashboard desktop dan editor pada jendela sempit ditinjau. Bukti tersimpan di .runtime/reports/ui-desktop-*.png dan ui-desktop-narrow-*.png, desktop-smoke.json dan desktop-windows.json.
- Backend telah diperbarui. Muat ulang halaman atau buka ulang aplikasi untuk menggunakan tampilan terbaru; installer native yang ada tetap dapat digunakan.
## Perubahan font seluruh UI - 1 Desember 2026

Permintaan terbaru mengganti Arial dengan bentuk huruf pada gambar. Plus Jakarta Sans dipilih sebagai pendekatan visual; nama font asli tidak dapat dipastikan dari screenshot. Judul, menu, label, input, tombol, tabel dan teks menggunakan font global yang sama. Jarak huruf tetap normal dan layout tetap desktop.

Font variable 200-800 dan lisensi SIL OFL disimpan di public/fonts/plus-jakarta-sans, dari repositori resmi google/fonts. Tidak ada permintaan Google Fonts saat runtime. Arial hanya menjadi fallback bila font lokal gagal dimuat.

File diperbarui: resources/css/app.css, desktop/tests/ui-review.mjs, README.md, PANDUAN-PENGUJIAN.md dan laporan ini. File baru: public/fonts/plus-jakarta-sans/PlusJakartaSans-Variable.ttf dan OFL.txt.

Verifikasi: scripts/run.ps1 berhasil; font lokal HTTP 200 (176288 bytes). scripts/smoke-desktop.ps1 -UiReview: 13 pemeriksaan lulus. Semua 12 halaman workspace memuat font lokal melalui document.fonts.load dan memakai Plus Jakarta Sans pada elemen teks/form; desktop normal dan jendela sempit tetap lulus. Screenshot dashboard ditinjau. Laporan: .runtime/reports/desktop-smoke.json. Pengujian Laravel tidak diulang karena tidak ada perubahan backend.
## Sidebar geser melalui tombol garis tiga - 1 Desember 2026

Sidebar awalnya tersembunyi. Tombol hamburger pada topbar membuka/menutupnya dengan animasi geser, dan konten ikut melebar atau menyempit. Pilihan disimpan di sessionStorage selama sesi. Escape menutup dari posisi fokus mana pun; fokus kembali ke tombol. Sidebar tersembunyi diberi inert dan aria-hidden, sedangkan tombol memiliki aria-expanded dan aria-controls. Preferensi reduced motion dihormati. Layout tetap desktop dan font tetap Plus Jakarta Sans.

File: resources/views/components/layouts/app.blade.php, resources/css/app.css, resources/js/app.js, desktop/tests/ui-review.mjs dan README.md. Screenshot: .runtime/reports/ui-sidebar-hidden.png.
Hasil: scripts/run.ps1 berhasil; scripts/smoke-desktop.ps1 -UiReview lulus 14 pemeriksaan, termasuk buka/tutup sidebar, konten melebar, pilihan tetap setelah reload, Escape dan inert. Screenshot sidebar tersembunyi sudah ditinjau. Tes backend tidak diulang karena perubahan hanya antarmuka.

## Dokumen & review digabung ke Pengajuan ST - 1 Desember 2026

Pengajuan ST kini memiliki tab Daftar pengajuan dan Dokumen & review. Seluruh isi repositori sebelumnya, termasuk daftar dokumen per pengajuan, versi terbaru, status, review, unduh dan pagination berada di /projects?tab=documents. Menu terpisah pada sidebar dihapus. Halaman versi, antrean pembuatan dan review per pengajuan tetap berada dalam navigasi Pengajuan ST. /documents mengalihkan ke lokasi baru. Query pagination mempertahankan tab. Query data tetap dibatasi VisibleProjects; kebijakan unduh/review tidak berubah.

File diubah: app/Http/Controllers/WorkspaceController.php, resources/views/components/layouts/app.blade.php, resources/views/projects/index.blade.php, resources/views/documents/index.blade.php, tests/Feature/WorkspaceUiTest.php, tests/Feature/ReviewTest.php, desktop/tests/ui-review.mjs. Komponen baru: resources/views/components/ui/submission-tabs.blade.php.

Verifikasi: scripts/run.ps1 berhasil. scripts/test.ps1 lulus 28 tes dengan 190 assertions, termasuk pengalihan URL lama, tampilan isi tab, isolasi dokumen dan akses review. Dua file tes yang diperbarui setelah build disalin ke container pengujian sebelum dijalankan. scripts/smoke-desktop.ps1 -UiReview lulus 14 pemeriksaan, termasuk tab dokumen di URL baru dan layout normal/sempit. Screenshot ui-desktop-dokumen.png ditinjau. Tidak ada migrasi atau penghapusan data.
## Dokumen & review melalui Detail - 1 Desember 2026

Menggantikan pengaturan tab gabungan sebelumnya: akses utama sekarang Pengajuan ST > Detail > Buka Dokumen & review. Kartu khusus pada halaman Detail menampilkan jumlah versi dan tautan pengajuan terkait. Riwayat versi, antrean pembuatan, draf DOCX, unduh, review serta persetujuan tetap ditangani halaman dokumen per pengajuan. Tab repositori pada daftar dihapus; alamat lama /documents dan /projects?tab=documents mengarah ke daftar pengajuan agar pengguna memilih Detail pengajuan yang tepat. Tidak ada perubahan data atau izin.

File diperbarui: app/Http/Controllers/WorkspaceController.php, resources/views/projects/index.blade.php, resources/views/projects/overview.blade.php, tests/Feature/WorkspaceUiTest.php, tests/Feature/ReviewTest.php, desktop/tests/ui-review.mjs dan README.md.

Verifikasi: scripts/run.ps1 berhasil; scripts/test.ps1 lulus 28 tes (191 assertions); scripts/smoke-desktop.ps1 -UiReview lulus 15 pemeriksaan, termasuk klik dokumen dari Detail pengajuan yang dipilih. Data dokumen pengguna di luar pengajuan tetap terlindungi dengan 403. Backend telah diperbarui; buka ulang aplikasi untuk memuat UI terbaru.
## Daftar pengajuan berbentuk tabel - 1 Desember 2026

Daftar Pengajuan ST berubah dari kartu menjadi tabel tujuh kolom: produk/pengajuan, pemohon/pengembang, standar/target EAL, status pengajuan, kelengkapan dokumen, pembaruan terakhir dan tindakan. Header memakai aksen #7BADE9, font tetap Plus Jakarta Sans. Tabel menggunakan header semantik, caption dan indikator progres aksesibel; kontainer dapat digulir horizontal. Pencarian, filter status/EAL, pilihan urutan, jumlah hasil dan pagination tetap memakai query backend yang sama. Kondisi kosong tetap tersedia. Detail tiap baris membuka ringkasan pengajuan dan akses Dokumen & review; editor hanya ditampilkan sesuai izin update.

File diperbarui: resources/views/projects/index.blade.php, resources/css/app.css dan desktop/tests/ui-review.mjs. Dashboard tetap memakai kartu. Tidak ada migrasi atau perubahan data.

Build scripts/run.ps1 berhasil. scripts/test.ps1: 28 tes lulus, 191 assertions. Screenshot .runtime/reports/ui-desktop-pengajuan.png ditinjau.
scripts/smoke-desktop.ps1 -UiReview: 16 pemeriksaan desktop lulus, termasuk tabel tujuh kolom, pencarian, Detail menuju dokumen dan review, serta layout pada jendela sempit.

## Editor dinamis EAL1/EAL2 - 1 Desember 2026
Tahap pertama master prompt: schema berversi, autosave dengan revisi, field conditional dan live draft PDF. Hasil: 36 tes backend (278 assertions), 12 pemeriksaan structured QA dan 16 regresi desktop lulus. PDF final masih dikunci. Rincian file, sumber, batasan dan backlog: [laporan EAL1/EAL2](MASTER-PROMPT-EAL1-EAL2.md).
