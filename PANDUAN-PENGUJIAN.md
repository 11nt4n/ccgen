
## Versi web lokal (7 Desember 2026)

Jalur utama sekarang:

    Set-Location -LiteralPath 'D:\1. Kuliah\0. PKL\ccgen'
    powershell -NoProfile -ExecutionPolicy Bypass -File .\Jalankan-CCGen-Web.ps1

Pengujian browser/MySQL memakai database terpisah:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1

Tambahkan -LiveAi untuk uji PRD dummy dengan model lokal nyata. Suite PHPUnit tetap dijalankan melalui scripts/test-portable.ps1 yang memaksa SQLite memory. Jangan mengganti konfigurasi suite tersebut ke database MySQL kerja.

Panduan terbaru: docs/WEB-LOKAL.md dan docs/ARSITEKTUR-WEB.md. Bagian pengujian desktop lama di bawah hanya referensi kompatibilitas.

# Menjalankan dan menguji CCGen Desktop

Semua perintah berikut dijalankan melalui PowerShell dari:

```powershell
cd 'D:\1. Kuliah\0. PKL\ccgen'
```

## Menjalankan aplikasi

Untuk versi lokal portable, jalankan server dan aplikasi desktop berikut. Runtime dan data aplikasi berada di D; Docker tidak diperlukan:

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-portable.ps1 -OpenDesktop
```

Installer siap digunakan berada pada `artifacts\desktop\CCGen-Setup.exe`. Jalankan installer dan pilih folder pada D (default `D:\1. Kuliah\0. PKL\ccgen\installed`). Buka `ccgen-desktop.exe` dari folder pemasangan setelah server aktif. Runtime WebView2 sudah disertakan; shortcut profil Windows tidak dibuat. Paket lokal belum ditandatangani sertifikat instansi.

Untuk menjalankan desktop langsung dari folder proyek:

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-desktop.ps1
```

Kedua langkah dapat digabung dengan opsi -StartServer pada run-desktop.ps1. Aplikasi langsung membuka halaman login menggunakan alamat server tersimpan, default http://127.0.0.1:8088. Tidak perlu menekan tombol koneksi. Jika server mati, aplikasi menyediakan tombol Coba lagi dan Pengaturan server. Login menggunakan akun pada server. Untuk akun demo lokal, konfigurasi akun dibaca seeder dari .env; kata sandi tidak dibundel ke aplikasi.

## Membangun installer

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\build-desktop.ps1
```

Build pertama mengunduh toolchain/dependensi ke D dan membutuhkan koneksi internet. Hasil build ditempatkan pada artifacts/desktop/CCGen-Setup.exe dan artifacts/desktop/CCGen-Desktop.exe. Gunakan installer untuk pemasangan; executable portable perlu ditemani runtime dan DLL yang disediakan build.

## Pengujian otomatis

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-portable.ps1
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-desktop.ps1
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\smoke-desktop.ps1
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\smoke-desktop.ps1 -OfflineServer
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-installer.ps1
```

Smoke test memerlukan server lokal aktif dan kredensial demo lokal pada `.env`; kredensial tidak dicetak ke laporan. `test-installer.ps1` memeriksa SHA256, memasang paket secara silent di `.runtime\installed-desktop`, lalu menjalankan smoke test aplikasi terpasang. Laporan dan screenshot berada pada `.runtime\reports`. Debugging CDP diaktifkan hanya untuk proses pengujian, bukan pada penggunaan normal.

Pengujian Laravel menggunakan database SQLite dalam memori. Data MySQL aplikasi tidak dihapus oleh skrip tes. Mode portable memakai SQLite di .runtime/portable; mode server Docker memakai MySQL; jangan memakai migrate:fresh pada database yang berisi data kerja.

## Pemeriksaan penggunaan

1. Startup otomatis membuka login tanpa klik koneksi; alamat server tersimpan dipakai kembali.
2. Alamat HTTP publik ditolak; HTTP loopback hanya untuk pengujian lokal.
3. Server yang tidak aktif menghasilkan pesan koneksi gagal, tombol Coba lagi, dan Pengaturan server. Mengubah alamat kemudian mencoba lagi membuka login.
4. Login benar membuka dashboard dan logout mengembalikan halaman login.
5. Pengguna hanya dapat membuka proyek yang diizinkan.
6. Menutup jendela login/workspace mengakhiri aplikasi, tanpa kembali ke launcher.
7. Dokumen yang diunduh tersimpan pada folder unduhan yang ditampilkan launcher.
8. Workspace tidak dapat memanggil perintah native launcher atau menavigasi ke domain lain.

## Penggunaan bersama

Laptop pengguna cukup dipasang CCGen Desktop. Server Laravel, Docker, MySQL, dan Redis dijalankan pada server instansi. Administrator memberikan alamat HTTPS server dan akun masing-masing pengguna.

Contoh perintah deployment, setelah domain dan server benar-benar tersedia:

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-production.ps1 -Domain 'st.instansi.go.id' -AcmeEmail 'pengelola@instansi.go.id'
```

Contoh domain harus diganti. HTTPS eksternal belum dapat diverifikasi sebelum DNS dan server nyata tersedia. Jangan menjalankan contoh itu untuk mengganti server lokal tanpa menyiapkan konfigurasi produksi dan akun yang sesuai.

## Memasang dengan folder sementara pada D

Gunakan skrip berikut agar installer mewarisi TEMP/TMP di folder proyek D:

```powershell
PowerShell -NoProfile -ExecutionPolicy Bypass -File .\scripts\install-desktop.ps1
```

Lokasi default: `D:\1. Kuliah\0. PKL\ccgen\installed`. Komponen sistem Windows dan penyimpanan internal Docker tetap mengikuti pengaturan sistem yang sudah ada.

### Jendela pertama aplikasi

Saat koneksi tersedia, jendela pertama yang terlihat langsung halaman login ST Workspace seperti versi web, di dalam aplikasi desktop. Launcher tidak ditampilkan selama startup normal dan tidak membuka browser eksternal. Halaman pemulihan hanya muncul jika konfigurasi atau koneksi gagal. Menutup jendela login/workspace mengakhiri aplikasi, tanpa kembali ke launcher.

## Pengujian UI baru

Rincian perubahan: [Implementasi UI/UX](docs/ui-implementation.md). Jalankan `scripts\smoke-desktop.ps1 -UiReview` untuk memeriksa seluruh halaman dengan tata letak desktop pada jendela normal dan sempit, font Plus Jakarta Sans lokal, pencarian, wizard, dan navigasi. Screenshot tersimpan di `.runtime\reports`. Perubahan antarmuka cukup diperbarui melalui `scripts\run-portable.ps1 -RebuildAssets`; installer native tidak perlu dibangun ulang.

## Pengujian editor dinamis
Jalankan scripts/test-structured-desktop.ps1 untuk menguji EAL1/EAL2 dan autosave melalui aplikasi desktop pada server QA 127.0.0.1:8089 dan SQLite terpisah. Detail batasan, sumber dan matriks acceptance: [implementasi EAL1/EAL2](docs/MASTER-PROMPT-EAL1-EAL2.md). PDF final tetap harus ditolak pada tahap pertama.

## Mode portable dengan AI lokal

    cd "D:\1. Kuliah\0. PKL\ccgen"
    .\scripts\run-portable.ps1 -OpenDesktop

Runtime, model dan data portable di D. Mode ini menggunakan SQLite lokal terpisah; data MySQL tidak dipindahkan.
Panduan: [AI lokal portable](docs/AI-LOKAL-PORTABLE.md).
Tes: .\scripts\test-portable.ps1; model asli: .\scripts\test-portable.ps1 -LiveAi.