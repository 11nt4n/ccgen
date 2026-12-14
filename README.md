# CCGen Web — Security Target Workspace

CCGen digunakan melalui browser untuk menyusun draf Security Target, mengelola pengajuan EAL1/EAL2, bukti pendukung, review, dan bantuan AI lokal. Aplikasi tidak menerbitkan sertifikat Common Criteria.

## Jalankan versi web lokal

Seluruh aplikasi, database, dokumen, model dan profil browser berada di **D:\1. Kuliah\0. PKL\ccgen**.

    Set-Location -LiteralPath 'D:\1. Kuliah\0. PKL\ccgen'
    powershell -NoProfile -ExecutionPolicy Bypass -File .\Jalankan-CCGen-Web.ps1

Alamat: **http://127.0.0.1:8088/login**

Launcher menjalankan MySQL, Laravel dan queue worker, memeriksa Ollama lokal, lalu membuka browser dengan profil di D. Tidak membutuhkan aplikasi desktop Tauri atau Docker Desktop. Akun yang sudah ada dipertahankan ketika migrasi. Kredensial tidak ditampilkan dalam log.

Menjalankan tanpa membuka browser:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-web.ps1

Menghentikan layanan:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\stop-web.ps1

Setelah mengubah CSS/JavaScript:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-web.ps1 -RebuildAssets -OpenBrowser

## Data dan migrasi

Backend utama versi web memakai **MySQL** pada 127.0.0.1:13307. Data aplikasi berada di .runtime/web dan database fisik MySQL di .runtime/mysql/data.

Migrasi pertama memeriksa SQLite lama, membuat snapshot, membuat skema MySQL, menyalin dan memverifikasi seluruh tabel serta berkas, lalu mengaktifkan environment web. Database SQLite lama dipertahankan sebagai cadangan; launcher portable lama mengarah ke runtime web setelah migrasi sehingga tidak menciptakan dua sumber data aktif.

Jangan menghapus .runtime/web/app.key atau mysql.credentials.json. File tersebut bersifat privat dan diperlukan untuk instalasi ini. Backup berisi data sensitif dan harus disimpan sesuai kebijakan instansi.

## Pengujian

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-portable.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1

Suite pertama memakai SQLite memory, sedangkan pengujian browser memakai database MySQL QA terpisah dan Chrome di D.

Pengujian tambahan dengan model lokal nyata dan PRD dummy:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -LiveAi

Pengujian AI nyata dapat memerlukan beberapa menit per kelompok kolom pada CPU.

## Arsitektur

- Laravel, Blade/Livewire dan Tailwind CSS.
- MySQL untuk akun, pengajuan, draf, bukti, riwayat dan antrean lokal.
- Penyimpanan dokumen privat dengan pemeriksaan izin proyek dan integritas hash.
- Queue worker terpisah untuk proses dokumen dan AI.
- Ollama/Qwen lokal; dokumen sumber dan hasil retrieval tetap di server lokal.
- PHPWord dan Dompdf untuk alur dokumen yang tersedia.
- Browser sebagai klien; tidak perlu PHP/MySQL/Ollama di setiap laptop apabila nanti memakai server bersama.

Panduan: [Web lokal](docs/WEB-LOKAL.md), [arsitektur web](docs/ARSITEKTUR-WEB.md), [paket EAL1](docs/PAKET-EAL1-13-KOMPONEN.md), [uji PRD dummy](docs/PANDUAN-UJI-AI-PRD-DUMMY.md).

## Server instansi

compose.yaml menyediakan susunan web Laravel/Apache, MySQL, Redis, worker, dan profil Ollama. Mode Docker adalah jalur deployment server tersendiri; jangan menjalankannya bersamaan dengan web lokal pada port 8088. Data Docker menggunakan bind mount di .runtime/docker-web.

Akses publik belum diaktifkan karena domain dan server belum tersedia. Server lokal memakai HTTP loopback untuk uji satu komputer. Sebelum akses pihak luar, gunakan domain/HTTPS, konfigurasi produksi, pengelolaan akun dan backup server. Konfigurasi Docker tidak otomatis memindahkan database MySQL lokal ke container.

## Batas dokumen

Tersedia form seluruh 13 komponen EAL1, namun kelengkapan isian bukan hasil evaluasi. Bukti implementasi, pengujian independen dan keputusan sertifikasi tidak dibuat otomatis. Preview tetap draf dan penguncian PDF final mengikuti validasi yang tersedia.

Kode desktop lama dipertahankan sebagai arsip kompatibilitas; jalur utama sekarang adalah web.

## Bantuan ST dari source code

Panel AI menerima ZIP source produk, menampilkan cakupan indeks dan kutipan file/baris, lalu mengusulkan isian ST untuk ditinjau pengguna. Log eksekusi dapat menjadi bukti pelengkap. Pengisian manual tetap tersedia.

Source Secure Vault tersedia sebagai arsip privat .runtime/reports/secure-vault-source.zip. Bukti pengujian berada di secure-vault-execution-evidence.txt pada direktori yang sama.

Eksekusi otomatis ZIP membutuhkan sandbox terisolasi di D yang belum tersedia. Tombol eksekusi diblokir sampai verifikasi engine terpenuhi. Pengujian repository Secure Vault oleh operator sudah dilakukan dengan data sintetis dan menemukan satu pemeriksaan audit yang gagal.

Panduan: [ST dari source code](docs/ST-DARI-SOURCE-CODE.md).