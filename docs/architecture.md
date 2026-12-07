# Arsitektur Sprint 0

> Keputusan terbaru: distribusi Windows memakai Tauri 2 + WebView2 dengan backend Laravel yang sama. Uji lokal menggunakan Docker di komputer ini. Lihat [arsitektur desktop](desktop-architecture.md) dan [panduan menjalankan](../PANDUAN-PENGUJIAN.md). Bagian berikut menyimpan baseline dan tahapan PRD.

## Baseline PRD

PRD `ccgen.docx` versi 1.0 (18 November 2026) meminta modular monolith Laravel, MySQL, Livewire/Blade/Tailwind, Redis queue, storage privat, PHPWord, PDF worker, dan Ollama opsional. MVP akan menghasilkan draf ST tujuh bab dengan traceability, review dan provenance. EAL memetakan **SAR**, sedangkan SFR dipilih dari kebutuhan TOE; tidak ada pemilihan SFR otomatis dari EAL. SG-KMS ST dipakai untuk contoh susunan bab saja.

## Modul dan urutan implementasi

| Modul | Sprint | Tanggung jawab |
|---|---:|---|
| Identity | 0 | Sesi, reset kata sandi, peran, izin dan policy proyek |
| Projects | 0â€“1 | Keanggotaan, profil TOE, versi dan isolasi proyek |
| StandardsCatalog / Requirements | 1 | Sumber CC berstatus draft/approved, EALâ€“SAR, SFR dan operasi eksplisit |
| DynamicForms / Traceability | 2 | Jawaban per versi schema, SPDâ†’objectiveâ†’SFRâ†’TSS, blocker |
| Evidence / DocumentGeneration | 3 | File privat, snapshot input, AST, DOCX/PDF, hash artefak |
| Review / Audit | 4 | Komentar, keputusan, persetujuan, unduhan terotorisasi, log |
| AiDrafting | 5 | Ollama opsional, JSON tervalidasi, sumber dan review manusia |

Aturan domain berada di `app/Domain`, model persistence di `app/Models`, policy di `app/Policies`, dan controller di `app/Http`. Modul `Identity` dan `Projects` sudah berisi layanan aktif; modul berikutnya ditambah bertahap tanpa memecah database. Semua query data proyek harus dibatasi `project_id` dan melalui policy. Admin global dapat mengelola katalog tetapi tidak memperoleh akses implisit ke proyek lain. Keputusan ini memenuhi isolasi proyek dan akan diperluas dengan tes API pada Sprint 1.

## Alur request dan data

Browser â†’ Apache/Laravel â†’ autentikasi sesi â†’ policy â†’ model/service domain â†’ MySQL. Operasi berat nantinya mengirim job ke Redis. `storage/app/private` dipakai untuk bukti dan artefak, tanpa symlink publik. Fitur AI dimatikan secara default dan Compose Ollama hanya aktif dengan profil `ai`; tidak ada panggilan keluar pada Sprint 0.

Skema sekarang membuat semua tabel minimum PRD supaya urutan foreign key jelas. Kolom `trace_links` menyediakan FK bertipe untuk tiga pasangan yang diizinkan: problemâ†’objective, objectiveâ†’requirement, requirementâ†’function. Sprint 2 harus menambahkan validasi kombinasi kolom, keunikan link, dan pembuktian semua record berada di proyek yang sama. Demikian juga `evidence_links` butuh validasi satu subjek dan konsistensi proyek sebelum endpoint upload dibuka. Tidak ada API yang menulis tabel tersebut pada Sprint 0.

`generation_jobs.input_snapshot`, hash dan versi template disiapkan untuk provenance. Sprint 3 harus memperlakukan snapshot dan artefak sebagai immutable. `audit_logs` tersedia, tetapi pencatatan event penolakan akses dan write-once enforcement baru menjadi gate Sprint 4; tes Sprint 0 hanya membuktikan 403 dan tidak bocornya konten.

## Keamanan dasar

Laravel menggunakan hash password, CSRF, session regeneration, cookie HttpOnly/SameSite, throttle login/reset, dan validasi server. Pendaftaran publik tidak tersedia. Secret berada di `.env` lokal. Session cookie `secure` perlu diaktifkan saat HTTPS. Kode tidak menyajikan file privat. Seed demo hanya dibuat bila password 12+ karakter diisi dan environment `local`. Data contoh hanya nama TOE generik; katalog normatif tetap kosong sampai disetujui penanggung jawab domain.

## Keputusan terbuka

Versi standar/skema default, EAL pertama, bahasa ST, lingkup pengguna eksternal, retensi RAG, dan kriteria persetujuan konten masih menunggu pemilik proses. Tidak ada nilai default normatif yang diasumsikan. Sprint 1 tidak dimulai sebelum gate Sprint 0 lulus pada PHP 8.3 dan MySQL Docker.
