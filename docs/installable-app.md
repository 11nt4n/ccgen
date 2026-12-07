# Aplikasi instalabel CCGen

PWA tetap tersedia sebagai opsi browser: pengguna dapat memasang ST Workspace dari browser ke desktop atau layar utama tanpa mengganti backend Laravel/Livewire. Ini cocok untuk kerja sama dengan pihak luar karena aplikasi dan dokumen tetap berada pada server pusat, bukan disalin ke setiap komputer.

## Memasang aplikasi

1. Jalankan CCGen dan buka halaman login di Chrome atau Edge.
2. Pilih tombol **Instal aplikasi** jika browser menampilkannya, atau gunakan opsi instal aplikasi pada menu browser.
3. Masuk menggunakan akun yang memiliki akses ke proyek.

Untuk pengujian lokal, `http://localhost:8088` dapat digunakan pada komputer yang menjalankan Docker. Kolaborator di komputer lain memerlukan deployment HTTPS pada server yang dapat mereka akses. Compose lokal saat ini hanya membuka port pada `127.0.0.1`, jadi tidak dapat digunakan langsung dari luar komputer tersebut.

## Privasi dan batasan

Manifest dan ikon adalah berkas publik. Tidak ada service worker atau cache offline untuk halaman login, sesi, dokumen ST, lampiran, maupun respons proyek. Aplikasi yang terpasang tetap membutuhkan koneksi ke server. Pengguna yang berbagi komputer sebaiknya keluar dari akun setelah selesai.

Hak akses tetap diperiksa oleh Laravel pada setiap permintaan. Instalasi PWA tidak memberi akses tambahan, tidak membuat salinan database lokal, dan tidak menggantikan TLS, akun pengguna, RBAC, audit, atau kebijakan unduhan. Untuk kerja sama eksternal, siapkan domain HTTPS, akun tiap orang, pembatasan keanggotaan proyek, dan proses pencabutan akses sebelum membuka layanan kepada pihak luar.

Distribusi Windows utama sekarang menggunakan installer Tauri pada `artifacts/desktop/CCGen-Setup.exe`. Lihat [arsitektur desktop](desktop-architecture.md) dan [panduan menjalankan](../PANDUAN-PENGUJIAN.md). Panduan ini hanya untuk opsi PWA.