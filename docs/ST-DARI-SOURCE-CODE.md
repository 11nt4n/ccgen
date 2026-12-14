# ST dari source code dan hasil eksekusi lokal

## Alur aplikasi

1. Buat/buka pengajuan ST, kemudian buka tombol AI.
2. Pada formulir sumber AI, pilih ZIP/dokumen atau folder source code, kemudian pilih sumber dan tekan **Kirim**. Folder dikemas sebagai ZIP di browser; struktur relatif dipertahankan. Sumber diindeks lalu bantuan untuk semua kolom ST kosong langsung dimulai.
3. Klik nama sumber untuk memeriksa file yang masuk, file yang dilewati, hash, redaksi dan potongan dengan rujukan file/baris.
4. Pantau progres bantuan AI. Model Ollama lokal memakai RAG; seluruh repository tidak dimasukkan sekaligus ke konteks model. Jika model belum siap, sumber tetap tersimpan dan tombol **Coba isi kolom kosong** melanjutkan tanpa unggah ulang.
5. Tinjau isi dan kutipan, pilih usulan, konfirmasi, lalu terapkan. Kolom manual dipertahankan. Informasi yang belum didukung bukti memerlukan klarifikasi.
6. Jika sandbox sudah diprovisikan, pilih arsip, runtime dan perintah test dalam array JSON, lalu jalankan. Log dan exit code menjadi sumber tambahan untuk LLM.

Analisis kode bukan eksekusi. Eksekusi satu perintah bukan bukti seluruh fitur lulus, bukan sertifikasi, dan bukan bukti tidak adanya kerentanan. Tujuan keamanan, asumsi lingkungan, batas TOE dan keputusan evaluasi tetap memerlukan konfirmasi pemilik produk/evaluator.

## Cakupan indeks

ZIP maksimal 20 MiB; maksimal 3.000 entri / 50 MB ukuran terurai. Kode yang diindeks maksimal 500 file / 2 MB, 256 KiB per file, 3.000 potongan. ZIP terenkripsi, symlink, path traversal, nama khusus Windows, dan path duplikat ditolak. File UTF-8 yang didukung mencakup PHP, JS/TS/Vue, Python, Java/Kotlin, Go, Rust, C/C++, C#, konfigurasi dan dokumentasi. SQL skema schema.sql/schema_sqlite.sql dapat diindeks; dump data tidak.

Dependensi, hasil build, database, .env dan beberapa format kunci tidak diindeks. Penyaringan/redaksi bukan pendeteksi semua jenis rahasia: hapus rahasia sebelum membuat ZIP. Arsip asli tersimpan privat. Daftar file dan hash membedakan isi asli dengan isi indeks setelah redaksi.

## Source Secure Vault yang diberikan pengguna

Source: D:\1. Kuliah\0. PKL\secure vault.

Script test-secure-vault-source.ps1 membuat snapshot kode di .runtime/secure-vault-source-*, dengan data sintetis di D. Tidak menyalin var, kredensial, direktori ccgen, atau data produksi. Script ini merupakan validasi operator atas repository yang sudah diketahui; bukan endpoint eksekusi bebas untuk unggahan web.

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-secure-vault-source.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-secure-vault-http.ps1

Laporan: .runtime/reports/secure-vault-source-qa.json.
Arsip untuk dicoba pada panel AI: .runtime/reports/secure-vault-source.zip.
Bukti hasil uji untuk sumber tambahan: .runtime/reports/secure-vault-execution-evidence.txt.

Hasil sesi 10 Desember 2026: 48/49 pemeriksaan lulus, termasuk lint PHP, pengujian PHP/Node yang dipilih, startup backend dan frontend HTTP 200. Tes folder_api_integration melaporkan rantai audit tidak valid; perlu investigasi, belum menjadi klaim bahwa audit aman. Tes Python, build React/Vite dan semua alur browser produk belum dijalankan. Jumlah pemeriksaan mencakup lint; bukan persentase coverage kode.

Indeks Secure Vault: 90 file, 27 dilewati, 1.117 potongan, 955.807 byte terbaca. Periksa laporan indeks untuk cakupan tepatnya.

## Eksekusi otomatis ZIP: prasyarat yang belum tersedia

Engine sandbox terisolasi dengan seluruh disk VM/data di D belum tersedia dan belum diverifikasi pada komputer ini. Tombol eksekusi menampilkan status ini dan tidak menjalankan source. Tidak ada Docker Desktop atau runtime di C yang dipanggil untuk mengakali prasyarat.

Konfigurasi administrator pada .env (nilai nyata diperlukan):

    SOURCE_SANDBOX_ENABLED=true
    SOURCE_SANDBOX_DOCKER=D:\LOKASI-CLI-TERVERIFIKASI\docker.exe
    SOURCE_SANDBOX_DATA_ROOT=D:\LOKASI-DISK-VM
    SOURCE_SANDBOX_PYTHON_IMAGE=REPOSITORY@sha256:DIGEST_IMAGE_TERVERIFIKASI
    SOURCE_SANDBOX_NODE_IMAGE=REPOSITORY@sha256:DIGEST_IMAGE_TERVERIFIKASI
    SOURCE_SANDBOX_PHP_IMAGE=REPOSITORY@sha256:DIGEST_IMAGE_TERVERIFIKASI

Image tidak di-pull otomatis. Image Linux harus berisi /bin/sh, runtime, dan dependensi produk yang diperlukan; kode membutuhkan perintah build/test yang sesuai. PHP dan Node dalam Secure Vault memerlukan image dengan kedua runtime untuk tes lintas bahasa. UI tidak menjalankan perintah arbitrer di host.

Administrator perlu memverifikasi disk VM dan engine secara nyata, lalu menyimpan catatan privat .runtime/sandbox/engine-verification.json berisi engine_id (Docker info ID), docker_root (Docker info DockerRootDir) dan vm_disk (path file disk VM di D di bawah SOURCE_SANDBOX_DATA_ROOT). Catatan ini adalah hasil verifikasi administrator, bukan bukti otomatis bahwa hypervisor tidak menulis di lokasi lain. Jangan membuat catatan palsu hanya agar health check lolos.

Worker sandbox harus dijalankan oleh akun khusus pada lingkungan terisolasi, terpisah dari worker AI:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\run-source-sandbox-worker.ps1

Batas container: jaringan none, root filesystem read-only, user nonroot, cap-drop ALL, no-new-privileges, PID 64, RAM 512 MB, CPU 1, timeout 120 detik, output 64 KB. Mount source read-only, ruang kerja sementara dalam /tmp. Image dipatok digest. Container dibersihkan setelah selesai/timeout. Ini pembatasan container; tetap perlukan VM khusus untuk kode tidak tepercaya.

Hanya file yang masuk indeks dijalankan memakai byte asli, bukan hasil redaksi agar arti program tidak berubah. File yang dilewati tidak ikut diuji. Bahasa lain dapat diindeks tetapi belum memiliki profil eksekusi. Status completed hanya berarti perintah yang dipilih keluar dengan kode 0; output tetap perlu ditinjau.

## Pengujian CCGen

    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-portable.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -SourceAi
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -SourceAi -SourceOnly -SourceArchive 'D:\1. Kuliah\0. PKL\ccgen\.runtime\reports\secure-vault-source.zip'

Tes otomatis mencakup ZIP berbahaya, otorisasi, privasi, kutipan file/baris, penerapan setelah review, pemblokiran tanpa sandbox, dan log RAG dengan mock yang diberi label. Uji container nyata belum dijalankan. Uji LLM nyata dilaporkan terpisah pada source-code-ai.json dan secure-vault-source-ai.json.

## Unggah folder langsung

Gunakan Chrome atau Edge yang mendukung pemilihan direktori. Pilih direktori produk yang spesifik; maksimal 100.000 file dipilih, kemudian maksimal 500 file / 2 MB lolos penyaringan, 256 KiB per file. Folder vendor, node_modules, .git, .runtime, .ccgen_work, storage, var, dist, build, coverage, target, cache Python dan virtualenv dilewati. Nama file rahasia/data yang dikenali dan format selain source/dokumentasi tidak dikirim. Daftar yang dilewati ditampilkan sebelum unggah. Penyaringan ini bukan deteksi semua rahasia inline; periksa kode sebelum mengirim.

Tidak memerlukan migrasi database. Hasil folder menggunakan penyimpanan ZIP privat, validasi server, indeks file/baris, RAG lokal dan pemeriksaan usulan yang sama. Unggah folder tidak mengaktifkan eksekusi host; prasyarat sandbox tetap berlaku.

Pengujian:

    D:\node.js\node.exe --test scripts/test-source-folder.mjs
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-web.ps1 -SourceOnly -FolderUpload

Hasil browser: .runtime/reports/folder-upload-qa.json; screenshot .runtime/reports/web-folder-upload.png.
Uji formulir terpadu memverifikasi unggah folder, ZIP, TXT, scope all dan retry tanpa duplikasi. Pada tes browser tersebut hanya respons pengantrean inferensi yang dimock; tidak menjalankan model untuk seluruh kolom. Tes LLM nyata tetap opt-in melalui -SourceAi / -LiveAi.