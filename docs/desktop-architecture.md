# CCGen Desktop dan server pusat

Keputusan arsitektur: Tauri 2 pada Windows, dengan Laravel/Livewire sebagai modular monolith pada server pusat. Vue tidak diperlukan. Pengguna menerima installer NSIS, sementara database dan pekerjaan dokumen tetap dijalankan oleh server.

```mermaid
flowchart TD
    User["Laptop pengguna: CCGen Desktop"] --> Launcher["Launcher lokal Tauri"]
    Launcher -->|HTTPS| Gateway["Caddy reverse proxy"]
    Gateway --> Laravel["Laravel + Blade + Livewire + Tailwind"]
    Laravel --> MySQL["MySQL"]
    Laravel --> Storage["Storage privat"]
    Laravel --> Redis["Redis queue"]
    Redis --> Worker["Laravel worker"]
    Worker --> PHPWord["PHPWord"]
    Worker --> Ollama["Ollama opsional"]
    Worker --> Storage
```

Saat startup, launcher membaca alamat server yang tersimpan dan otomatis membuka `/login`. Untuk instalasi lokal baru, defaultnya `http://127.0.0.1:8088`. Pengguna tidak perlu memilih server atau menekan tombol koneksi. Jika koneksi gagal, halaman pemulihan menampilkan Coba lagi dan Pengaturan server. Autentikasi tetap wajib dan ditangani oleh Laravel.

## Batas kepercayaan

Launcher dibundel sebagai aset lokal dan hanya memiliki dua perintah native: membaca alamat server dan membuka workspace. Aksesnya dibatasi capability untuk jendela bernama launcher. Workspace remote tidak mendapatkan capability atau akses filesystem, shell, dan perintah konfigurasi native.

Alamat server harus berupa origin HTTPS tanpa username, password, path tambahan, fragment, atau query. HTTP hanya diperbolehkan pada localhost/loopback untuk uji satu komputer. Navigasi workspace dibatasi pada origin yang dipilih; pop-up dan permintaan kamera/mikrofon/lokasi ditolak. Sertifikat HTTPS tidak diabaikan.

Laravel tetap memeriksa autentikasi, RBAC, dan keanggotaan proyek pada setiap operasi. Frontend server menggunakan autentikasi sesi dan perlindungan CSRF yang sama dengan web. Tidak ada token autentikasi yang disimpan oleh launcher.

Respons aplikasi memakai Cache-Control private, no-store, max-age=0. Workspace tidak menyediakan sinkronisasi offline. Pengunduhan eksplisit tetap menghasilkan salinan file lokal yang harus dikelola pengguna.

## Penyimpanan dan build di D

Seluruh source dan perintah build berasal dari D:\1. Kuliah\0. PKL\ccgen. Rustup, Cargo, GNU compiler, npm cache, temporary files, dan build output diarahkan ke .runtime pada direktori tersebut. Installer hasil akhir berada pada artifacts/desktop.

Saat dijalankan melalui scripts/run-desktop.ps1, profil WebView2, alamat server, dan unduhan berada pada .runtime/desktop-data. Aplikasi yang dipasang menggunakan folder data di sebelah executable. Alamat folder dapat diatur melalui CCGEN_DATA_DIR dan wajib berupa path absolut pada drive D.

Source desktop tidak menyertakan .env, database, kata sandi demo, atau kredensial MySQL. Profile browser tetap dapat berisi cookie sesi dan harus dilindungi dengan akun Windows serta penguncian perangkat.

Penyimpanan fisik image dan named volumes Docker mengikuti disk image Docker Desktop. Pengaturan itu berada di luar lokasi source proyek. Windows juga tetap menggunakan komponen sistemnya; aturan folder proyek pada D tidak berarti sistem operasi berhenti mengakses drive sistem.

## Lingkungan

- Lokal: Compose membuka app pada 127.0.0.1:8088. Gunakan http://127.0.0.1:8088 pada launcher di komputer yang sama.
- Bersama: tambahkan compose.production.yaml. Caddy membuka port 80/443 dan meneruskan ke app:80; port app tidak dipublikasikan langsung. Database, Redis, dan Ollama tidak memiliki port host.
- HTTPS memerlukan domain nyata, DNS ke server, serta akses port 80/443. Skrip run-production.ps1 menerima domain dan email pengelola sertifikat.
- Domain dalam contoh dokumentasi tidak digunakan sebagai layanan aktif.

## Pembaruan dan distribusi

Perubahan Laravel dideploy di server. Perubahan launcher atau runtime WebView2 memerlukan installer versi baru. Distribusi awal menggunakan installer manual dengan SHA256. Sertifikat penandatanganan Windows milik instansi diperlukan sebelum distribusi produksi yang bertanda tangan; private key tidak disimpan dalam repo.

Pembaruan otomatis belum diaktifkan karena memerlukan endpoint rilis dan pengelolaan kunci tanda tangan. Paket belum boleh disebut bertanda tangan sampai sertifikat instansi benar-benar digunakan.

## Pengujian

Pengujian Rust memeriksa aturan transport, pembatasan origin, dan path data. Pengujian Laravel mencakup autentikasi, RBAC proyek, katalog, editor, bukti, dokumen, review, AI opsional, serta respons privat. Pengujian desktop harus memeriksa launcher, kegagalan koneksi, login, dan penolakan akses native dari workspace remote.

### Jendela pertama aplikasi

Saat koneksi tersedia, jendela pertama yang terlihat langsung halaman login ST Workspace seperti versi web, di dalam aplikasi desktop. Launcher tidak ditampilkan selama startup normal dan tidak membuka browser eksternal. Halaman pemulihan hanya muncul jika konfigurasi atau koneksi gagal. Menutup jendela login/workspace mengakhiri aplikasi, tanpa kembali ke launcher.
