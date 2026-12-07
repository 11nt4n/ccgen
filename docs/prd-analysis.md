# Analisis PRD Common Criteria Security Target Generator

Sumber: `../../../ccgen.docx`, versi 1.0, 18 November 2026. Dokumen ini dibaca sebagai spesifikasi kebutuhan. Bagian 13 berisi contoh instruksi untuk Codex; pelaksanaan proyek ini mengikuti permintaan pengguna saat ini, yaitu memulai dari Sprint 0 dan menunggu hasil uji sebelum Sprint 1.

## Inti produk dan batas klaim

Produk menyusun **draf** Security Target (ST) dan paket persiapan evaluasi, bukan sertifikat atau keputusan kepatuhan. Identitas TOE harus diinput sekali dan dipakai di seluruh bab. Struktur tujuh bab mengikuti contoh SG-KMS ST, tetapi narasi, algoritme, hasil uji dan klaim keamanan SG-KMS tidak menjadi data TOE baru. EAL menyelesaikan paket SAR dari master terverifikasi; pemilihan SFR tetap berdasarkan TOE, PP/ST dan tujuan keamanan.

## Cakupan kebutuhan per fase

| Area PRD | Kebutuhan | Status Sprint 0 |
|---|---|---|
| Peran (1.3), FR-01 | Admin, author, reviewer, approver, auditor; login, reset, RBAC | Peran/izin, login, reset, policy proyek, tes |
| Alur proyek (3), FR-02 | Identitas TOE, anggota, status dan isolasi | Skema, profil demo, halaman baca dan 403; CRUD Sprint 1 |
| Katalog (FR-03–05), BR-01/04 | CC version, sumber, EAL/SAR, SFR/operasi | Skema tanpa isi normatif; layanan Sprint 1 |
| Form dan graph (FR-06–08), BR-03 | Schema form, SPD, objective, traceability | Skema dan FK; validasi/rule engine Sprint 2 |
| Bukti (FR-09), BR-05 | Upload privat, checksum, whitelist, kaitan klaim | Disk privat dan skema; upload/scan Sprint 3 |
| Dokumen (FR-10), BR-02/07 | ST tujuh bab, AST, DOCX/PDF, snapshot | PHPWord dan skema; builder Sprint 3 |
| Review/audit (FR-11/12), BR-06 | Blocker, komentar, approval, provenance | Skema; workflow dan audit enforcement Sprint 4 |
| AI (FR-13/14), bagian 9 | Ollama lokal opsional, citation, JSON, fallback | Flag mati dan service opsional; adaptor Sprint 5 |
| P1 (FR-15/16) | Readiness dan ZIP | Ditunda sesuai backlog |

## Aturan keamanan dan kualitas

- NFR-01/02: akses proyek berdasarkan membership, session dan CSRF Laravel, throttle login/reset, password hash; HTTPS dan secure cookie wajib saat deployment.
- NFR-03/04: file dibatasi MIME/ukuran/ekstensi dan disimpan privat; dokumen dan AI dibatasi outputnya. Endpoint file belum dibuka.
- NFR-05/07: audit tidak boleh merekam rahasia; backup dan restore test perlu dirancang sebelum deployment.
- NFR-06: generation menjadi job Redis, bukan request sinkron; target p95 form diukur pada MVP.
- NFR-08/09/10: draf diberi status, form berlabel dan keyboard accessible, dependency dikunci serta diuji.

## Acceptance criteria dan gate

| AC | Verifikasi yang diperlukan | Sprint target |
|---|---|---:|
| 01 EAL | SAR tepat dari master approved, SFR TOE tidak berubah | 1 |
| 02 data reuse | TOE sama di cover, bab 1, metadata | 3 |
| 03 traceability | orphan threat menghasilkan blocker berlink | 2 |
| 04 no fabrication | AI tanpa bukti memberi needs-review | 5 |
| 05 dokumen | DOCX/PDF tujuh bab dapat dibuka | 3 |
| 06 authorization | lintas proyek 403, tanpa konten, event audit | 0 untuk 403; 4 untuk audit |
| 07 versioning | snapshot/hash baru; artefak lama tetap | 3 |
| 08 AI offline | template deterministik tetap menghasilkan draf | 3, diuji lagi di 5 |
| 09 review | blocker mencegah approval | 4 |
| 10 integrity | hash unduhan cocok dan akses berizin | 4 |

Gate Sprint 0: migrasi dan seed lulus, frontend dapat dibangun, login/logout/reset lulus, policy proyek menolak nonanggota, Compose valid dan `up` berhasil di mesin dengan Docker daemon. Baru setelah gate tersebut lulus, Sprint 1 boleh membuat katalog dan CRUD proyek.

## Keputusan yang belum ditetapkan

PRD bagian 15 meninggalkan versi CC/skema, EAL pertama, bahasa ST, cakupan tenant eksternal, dokumen RAG/retensi, serta standar review. Tidak ada default normatif di database. Penerapan sumber resmi CC/CEM dan aturan skema perlu kurasi penanggung jawab domain sebelum katalog dipublikasikan.
