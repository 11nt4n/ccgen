# Menjalankan CCGen Web di D

## Mulai dari PowerShell

    Set-Location -LiteralPath 'D:\1. Kuliah\0. PKL\ccgen'
    powershell -NoProfile -ExecutionPolicy Bypass -File .\Jalankan-CCGen-Web.ps1

Buka http://127.0.0.1:8088/login. Browser portable terbuka menggunakan profil D. Jika sudah memiliki browser sendiri, cukup jalankan scripts/run-web.ps1 lalu buka alamat tersebut.

Gunakan akun yang sama seperti sebelum migrasi. Database MySQL baru mempertahankan akun/password hash dan peran proyek.

## Menghentikan

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\stop-web.ps1

Server dan worker dihentikan; MySQL dihentikan melalui perintah shutdown. Ollama dapat tetap aktif dan melepas model setelah idle.

## Direktori

| Isi | Lokasi |
|---|---|
| Kode proyek | D:\1. Kuliah\0. PKL\ccgen |
| Database MySQL | .runtime/mysql/data |
| Dokumen privat | .runtime/web/storage/app/private |
| Kunci enkripsi | .runtime/web/app.key |
| Kredensial database | .runtime/web/mysql.credentials.json |
| Backup | .runtime/web/backups |
| Bukti migrasi | .runtime/web/migration-complete.json |
| Laporan migrasi/pemulihan | .runtime/web/reports |
| Profil browser | .runtime/web/browser-profile |
| Database SQLite lama | .runtime/portable/database.sqlite |
| Model AI | .runtime/ollama-models |

Jangan mempublikasikan kredensial, kunci, database atau backup. Document root web tetap public/.

## Backup lengkap

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\backup-web.ps1

Perintah ini mencadangkan SQL, dokumen privat, environment aplikasi dan kunci enkripsi dalam satu folder privat di D. Simpan folder backup dengan akses terbatas.

## Backup MySQL

    Set-ExecutionPolicy -Scope Process Bypass -Force
    . .\scripts\web-env.ps1
    & $phpExecutable .\scripts\web-database.php backup

Backup SQL dibuat tanpa menampilkan password. Snapshot ini memuat schema dan data. Cadangkan storage/app serta app.key bersama database. Menjalankan run-web.ps1 pada instalasi yang sudah dimigrasikan juga membuat snapshot MySQL sebelum menerapkan migrasi skema baru.

Uji pemulihan ke database terpisah:

    & $phpExecutable .\scripts\web-database.php restore-check 'D:\1. Kuliah\0. PKL\ccgen\.runtime\web\backups\NAMA-BACKUP.sql'

Perintah ini tidak menimpa database kerja. Simpan laporan hasil pemeriksaan sebelum melakukan pemulihan nyata.

## Pengujian

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-portable.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -LiveAi

QA memakai database ccgen_web_qa_* dan port 8090. Data uji bukan data pengajuan kerja. File PRD dummy tersedia pada docs/contoh/PRD-DUMMY-NUSA-DOCUMENT-WORKSPACE.txt.

## Runtime dari sumber resmi

MySQL menggunakan ZIP Archive dari situs MySQL dan checksum yang dipublikasikan. Chrome berasal dari manifest Chrome for Testing resmi Google. Runtime tidak dipasang sebagai service sistem; tidak diperlukan instalasi ke profil C.

- https://dev.mysql.com/downloads/mysql/8.4.html
- https://dev.mysql.com/doc/refman/8.4/en/windows-install-archive.html
- https://googlechromelabs.github.io/chrome-for-testing/

Skrip setup-web-runtime.ps1 dapat melanjutkan unduhan yang terputus dari potongan yang sudah ada. Seluruh cache unduhan berada di .runtime/downloads.

## Catatan

Versi web lokal tidak memerlukan .exe Tauri. Perubahan JavaScript/CSS memerlukan run-web.ps1 -RebuildAssets; perubahan Blade/PHP tersedia setelah muat ulang. Model lokal dapat memerlukan beberapa menit untuk satu kelompok isian.

Jangan menjalankan container Docker aplikasi lama pada port 8088. Jalankan web melalui launcher baru agar environment, lokasi storage dan database konsisten.
