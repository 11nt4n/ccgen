# Hasil implementasi CCGen Desktop lokal

Tanggal verifikasi: 30 November 2026. Direktori kerja: `D:\1. Kuliah\0. PKL\ccgen`.

## Hasil

CCGen sekarang memiliki aplikasi Windows x64 berbasis Tauri 2 dengan launcher lokal dan workspace Laravel/Livewire. Backend lokal tetap berjalan melalui Docker: Laravel, MySQL 8.4, Redis, worker dan storage privat. PHPWord tetap menghasilkan dokumen di server. Ollama tetap opsional dan tidak diaktifkan oleh installer.

Installer: `artifacts/desktop/CCGen-Setup.exe` (440.986.355 byte; sekitar 421 MiB). WebView2 Fixed Runtime 158.0.4370.45 x64 disertakan. Paket tidak berisi `.env`, database atau password demo. Paket lokal belum memakai sertifikat penandatanganan instansi.

SHA256 installer:

```text
C7370B939C487468C81CA4A22E0DD7A0FB91A9FF4038EFADDEA45E4F096AE61A
```

## Verifikasi jendela pertama: langsung login

Launcher sekarang dibuat dengan `visible(false)`. Ketika server tersedia, satu-satunya jendela aplikasi yang terlihat adalah `CCGen - ST Workspace` berisi halaman login. Jendela koneksi hanya ditampilkan jika pembacaan konfigurasi atau koneksi gagal. Tidak ada pemanggilan browser eksternal. Menutup login/workspace mengakhiri aplikasi, tanpa menampilkan launcher kembali.

Pengujian Win32 melalui `desktop/tests/window-probe.cs` memantau jendela aplikasi setiap 10 ms, memeriksa judul jendela yang terlihat dan menutup workspace dengan WM_CLOSE. Hasil release dan hasil instalasi sama-sama lulus: hanya workspace terlihat pada startup normal, dan proses berakhir setelah jendela ditutup. Skenario offline tetap lulus dan hanya pada skenario tersebut jendela pemulihan terlihat.

Bukti tambahan: `.runtime/reports/desktop-windows.json`, `.runtime/reports/desktop-windows-offline.json`, dan `.runtime/reports/desktop-login.png`. Perubahan ada pada `desktop/src-tauri/src/main.rs`, `scripts/smoke-desktop.ps1`, `scripts/run-desktop.ps1`, `desktop/tests/smoke.mjs`, helper Win32 baru dan dokumentasi. Installer final telah dibangun ulang dan diuji pemasangannya.

## Pembaruan: langsung membuka halaman login

Startup sekarang otomatis memakai alamat server tersimpan dan membuka halaman login, tanpa klik Buka workspace. Jika server tidak tersedia, aplikasi menyediakan Coba lagi dan Pengaturan server. Pengujian normal lulus 7 pemeriksaan; pengujian `scripts/smoke-desktop.ps1 -OfflineServer` lulus 8 pemeriksaan termasuk pemulihan ke login setelah alamat diperbaiki. Laporan pemulihan berada pada `.runtime/reports/desktop-smoke-offline.json` dan screenshot `.runtime/reports/desktop-offline.png`.

File perubahan: `desktop/ui/launcher.js`, `desktop/ui/index.html`, `desktop/ui/launcher.css`, `desktop/tests/smoke.mjs`, `scripts/smoke-desktop.ps1`, serta panduan terkait. Backend dan autentikasi tetap memakai implementasi yang telah diuji.

## Perintah dan hasil pengujian

Semua skrip dijalankan dengan `PowerShell -NoProfile -ExecutionPolicy Bypass -File` dari folder proyek.

| Skrip / pemeriksaan | Hasil |
|---|---|
| `scripts/build-desktop.ps1 -SkipSetup` | Build release Windows x64 dan installer NSIS berhasil |
| `scripts/test.ps1` | 24 tes lulus; 132 assertions; SQLite dalam memori |
| `scripts/test-desktop.ps1` | 3 tes Rust lulus: transport, origin navigasi, lokasi data |
| `scripts/smoke-desktop.ps1` dengan executable release | 7 pemeriksaan lulus; startup otomatis ke login |
| `scripts/test-installer.ps1` | SHA256 cocok; instalasi silent exit 0; 7 pemeriksaan aplikasi terpasang lulus |
| `docker compose ps` | app dan worker aktif; MySQL dan Redis healthy |
| `php artisan migrate:status` di container app | Seluruh 7 migrasi berstatus Ran pada MySQL |

Tes installer memasang aplikasi di `.runtime/installed-desktop`, lalu mengujinya menggunakan direktori data default di sebelah executable. Folder `data/launcher-profile`, `data/profiles`, `data/downloads` dan `data/server.json` terbentuk di D.

Pemeriksaan desktop mencakup launcher, pesan gagal server mati, penolakan HTTP publik, pembukaan login Laravel, penolakan perintah native dari workspace, login dashboard, pemblokiran navigasi ke origin lain, header no-store dan logout.

Bukti lokal:

- `.runtime/reports/desktop-smoke.json`
- `.runtime/reports/desktop-launcher.png`
- `.runtime/reports/desktop-dashboard.png`

## File yang dibuat

- `desktop/package.json`, `desktop/package-lock.json`, `desktop/.gitignore`
- `desktop/ui/index.html`, `desktop/ui/launcher.css`, `desktop/ui/launcher.js`, `desktop/ui/app.png`
- `desktop/src-tauri/Cargo.toml`, `desktop/src-tauri/Cargo.lock`, `desktop/src-tauri/build.rs`
- `desktop/src-tauri/tauri.conf.json`, `desktop/src-tauri/capabilities/launcher.json`
- `desktop/src-tauri/src/main.rs`, `desktop/src-tauri/src/policy.rs`
- `desktop/src-tauri/installer-template.nsi`, `desktop/src-tauri/installer-hooks.nsh`
- `desktop/src-tauri/icons/` (ikon hasil generator Tauri)
- `desktop/tools/windres.rs`, `desktop/tests/smoke.mjs`
- `scripts/desktop-env.ps1`, `scripts/setup-desktop.ps1`, `scripts/configure-mingw.ps1`, `scripts/setup-webview2.ps1`
- `scripts/build-desktop.ps1`, `scripts/run-desktop.ps1`, `scripts/install-desktop.ps1`
- `scripts/test-desktop.ps1`, `scripts/smoke-desktop.ps1`, `scripts/test-installer.ps1`
- `app/Http/Middleware/PrivateResponses.php`, `tests/Feature/PrivateResponseTest.php`
- `compose.production.yaml`, `docker/caddy/Caddyfile`, `scripts/run-production.ps1`
- `docs/desktop-architecture.md`, `docs/desktop-verification.md`, `PANDUAN-PENGUJIAN.md`
- Hasil build `artifacts/desktop/CCGen-Setup.exe`, `CCGen-Desktop.exe`, `WebView2Loader.dll`, `webview2/`, `SHA256SUMS.txt`

File diperbarui: `bootstrap/app.php`, `.dockerignore`, `.gitignore`, `README.md`, `docs/architecture.md`, dan `docs/installable-app.md`.

## Menjalankan

Pastikan Docker Desktop aktif:

```powershell
cd 'D:\1. Kuliah\0. PKL\ccgen'
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-desktop.ps1 -StartServer
```

Aplikasi otomatis membuka login melalui server tersimpan, default `http://127.0.0.1:8088`. Akun demo lokal mengikuti `.env`. Untuk memasang paket dengan TEMP/TMP di D, gunakan `scripts/install-desktop.ps1`. Lokasi instalasi default berada di dalam folder proyek, yaitu `D:\1. Kuliah\0. PKL\ccgen\installed`.

## Batas verifikasi

Hasil ini berlaku untuk lingkungan Windows x64 lokal yang diuji. Domain dan server instansi belum tersedia, sehingga akses lintas laptop dan HTTPS publik belum diuji. Konfigurasi Caddy/Compose produksi disiapkan untuk tahap tersebut. Pembaruan otomatis belum diaktifkan; pembaruan launcher dan WebView2 memakai installer baru.

Workspace membutuhkan server aktif dan tidak menyimpan dokumen untuk penggunaan offline. Cookie sesi berada pada profil WebView2; unduhan eksplisit menghasilkan file lokal. Penyimpanan internal Docker Desktop dan komponen sistem Windows mengikuti pengaturan sistem yang sudah ada. Skrip mengarahkan file proyek, toolchain, cache, profil, hasil build dan temporary installer ke D.