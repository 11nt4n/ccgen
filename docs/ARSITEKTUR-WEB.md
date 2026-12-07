# Arsitektur CCGen Web

## Alur utama

    Browser pengguna
        |
        | HTTP loopback untuk uji lokal / HTTPS pada server instansi
        v
    Laravel + Blade/Livewire + Tailwind
        |-- Autentikasi session, CSRF, policy proyek dan RBAC
        |-- MySQL: akun, anggota, pengajuan, draf, review, audit
        |-- Penyimpanan privat: bukti, dokumen dan sumber PRD
        |-- Queue: worker proses dokumen dan AI
                    |
                    v
              Retrieval sumber proyek
                    |
                    v
              Ollama / Qwen lokal
                    |
                    v
              Usulan + kutipan -> review pengguna -> simpan draf

## Mode lokal yang dapat dicoba

- Browser Chrome portable dengan profil/cache di D.
- Laravel pada 127.0.0.1:8088.
- MySQL pada 127.0.0.1:13307, hanya loopback.
- Queue database MySQL; worker PHP terpisah dari request halaman.
- Ollama pada 127.0.0.1:11435. AI bersifat opsional bagi pengisian manual.
- Runtime, model, data, backup dan log berada di direktori proyek D.

Server PHP bawaan digunakan untuk uji lokal, bukan server publik dengan banyak koneksi. Model CPU tetap dapat lambat; perpindahan ke web tidak mempercepat inferensi model itu sendiri.

## Mode server bersama

compose.yaml memakai Apache/PHP, MySQL, Redis dan worker; profil ai menyediakan Ollama serta worker AI dengan batas waktu 1500 detik dan retry_after 1800 detik. Database dan Redis tidak dipublikasikan ke jaringan host. Aplikasi dipublikasikan hanya melalui loopback, agar reverse proxy HTTPS menjadi titik masuk pada server instansi.

Tidak ada panggilan OpenAI/API cloud untuk isi dokumen. Browser tidak mengakses Ollama secara langsung. Autentikasi dan otorisasi dilakukan backend; admin global tidak otomatis memperoleh akses semua proyek. Catatan reviewer terpisah dari bukti pengembang.

## Migrasi

1. Hentikan hanya proses portable CCGen yang tercatat dan tervalidasi.
2. Periksa integrity_check SQLite dan snapshot database sumber.
3. Buat skema MySQL melalui migrasi Laravel.
4. Salin storage aplikasi, periksa SHA-256 setiap file dan tolak konflik.
5. Impor seluruh tabel dalam transaksi; tolak target yang sudah berisi data pengguna.
6. Verifikasi jumlah dan hash isi tabel setelah normalisasi representasi JSON/timestamp antar database.
7. Periksa foreign key dan buat marker migrasi.
8. Aktifkan .env web dengan backup .env lama. Kunci enkripsi tetap sama.
9. Jalankan web dan worker MySQL. Launcher lama diarahkan ke runtime web.

Session browser lama tidak disalin; pengguna login kembali. Password akun tetap berupa hash yang sama.

Snapshot form ST lama dipertahankan agar riwayat tetap dapat dibaca. Penghapusan paket lama pada UI tidak menghapus snapshot data yang diperlukan riwayat.

## Batas penerapan

Versi lokal dapat diuji pada komputer ini. Hosting bersama, DNS, HTTPS publik dan uji kapasitas banyak pengguna memerlukan lingkungan server yang nyata. Tidak ada domain atau akses eksternal yang dibuat oleh migrasi lokal.
