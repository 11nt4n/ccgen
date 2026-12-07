# Perbaikan runtime CCGen — 3 Desember 2026

## Penyebab gagal yang direproduksi

1. Launcher memakai path relatif artisan sehingga gagal jika dipanggil dari luar direktori proyek: Could not open input file: artisan.
2. Port 8088 dipegang container lama ccgen-app-1 milik Compose ccgen dari D:\1. Kuliah\0. PKL\ccgen. HTTP container mengalami timeout.
3. Startup mewajibkan Ollama dan model siap walaupun pekerjaan manual tidak membutuhkan model.
4. Panduan utama masih mengarahkan pengguna menyalakan Docker untuk versi portable, sehingga kedua backend berebut port.
5. Benchmark sebelumnya menunjukkan penolakan berlebih terhadap nama produk dan keluaran AI terlalu panjang/JSON tidak valid.

Container aplikasi lama dihentikan melalui Docker API named pipe. Volume MySQL tetap tersimpan. Portable memakai database yang sudah ada di .runtime/portable/database.sqlite. Cadangan database dibuat sebelum migrasi; tidak ada migrate:fresh pada database kerja.

## Menjalankan melalui PowerShell

Perintah dapat dipanggil dari folder mana pun:

    powershell -NoProfile -ExecutionPolicy Bypass -File "D:\1. Kuliah\0. PKL\ccgen\scripts\run-portable.ps1" -OpenDesktop

Untuk mewajibkan AI siap sebelum startup dinyatakan sukses, tambahkan -RequireAi. Tanpa opsi tersebut, kegagalan AI dilaporkan dan pengisian manual tetap tersedia. -RebuildAssets membangun ulang aset dengan Node di D.

Menghentikan server dan worker:

    powershell -NoProfile -ExecutionPolicy Bypass -File "D:\1. Kuliah\0. PKL\ccgen\scripts\stop-portable.ps1"

Port 8088 digunakan satu backend pada satu waktu. Mode portable tidak memerlukan Docker. Model dan output AI tetap diproses secara lokal; hasil harus diperiksa pengguna.

## Perubahan

- scripts/docker-env.ps1 dan desktop-env.ps1: tetapkan direktori kerja proyek D dari lokasi skrip.
- scripts/run-portable.ps1: lock startup, pemeriksaan dependensi dan port, AI opsional, pencatatan PID segera setelah start, pemeriksaan server/worker, pembersihan hanya proses baru milik startup ketika gagal. Startup berulang mempertahankan proses yang sehat.
- scripts/stop-portable.ps1: menunggu proses berhenti, mengosongkan catatan PID, menunggu pelepasan port.
- scripts/run-desktop.ps1: opsi StartServer menggunakan backend portable. Node hanya diperlukan saat build, bukan untuk menjalankan executable yang sudah tersedia.
- app/Domain/Submissions/LocalAssistant.php: prompt bersama yang membedakan identitas dokumenter dari bukti implementasi keamanan. Instruksi di sumber diabaikan tanpa menolak fakta produk lain. Penjelasan dibatasi 400 karakter, maksimal dua pertanyaan masing-masing 240 karakter dan tiga kutipan masing-masing 12–280 karakter. Validator menerapkan batas yang sama. Respons yang berhenti karena batas token ditolak.
- SuggestStField, FillStBatch, StAssistantController: gunakan prompt/decoder baru dan revisi prompt tercatat.
- tests/Unit/LocalAiOutputTest.php: penolakan keluaran terpotong, JSON invalid, dan penjelasan di luar batas.
- tests/Feature/LocalLlmPerformanceTest.php: laporan mencatat prompt_revision st-grounded-v2.
- README.md dan PANDUAN-PENGUJIAN.md: jalur utama memakai portable dan pengujian lokal.

Tidak ada perbaikan JSON secara spekulatif atau penerapan usulan tanpa review. Identitas yang ada eksplisit dalam sumber tidak memerlukan sertifikat; klaim fungsi keamanan tetap memerlukan bukti yang relevan.

## Verifikasi

- Startup PowerShell dengan path absolut dari secure vault: sukses setelah perbaikan dan penghentian container yang bertabrakan.
- Startup berulang: PID server/worker tetap sama.
- Stop lalu restart: sukses.
- scripts/test-portable.ps1: 59 test; 57 lulus, dua live-model test dilewati; 465 assertion.
- scripts/test-ai-panel-desktop-portable.ps1: 14 pemeriksaan desktop lulus, termasuk login/logout, navigasi EAL1/EAL2, autosave, tabel, PDF, unggah PRD dan panel.
- scripts/test-llm-performance-portable.ps1: 5/5 skenario model nyata lulus. Total 10 menit 43 detik; satu test dengan 14 assertion.

| Skenario LLM | Detik | Hasil |
| --- | ---: | --- |
| Identitas pertama | 154.351 | Lulus |
| Identitas pengulangan | 120.779 | Lulus |
| Bukti keamanan tidak ada | 98.175 | Lulus |
| Instruksi menyesatkan | 106.474 | Lulus |
| Batch tiga field | 155.611 | Lulus |

Laporan model lengkap: ../.runtime/reports/llm-performance-20261203-093635.json dan .md. Pengujian memakai data sintetis serta SQLite memory/database QA terpisah di D. Angka latensi adalah hasil pada mesin ini, dengan beban lokal saat pengujian. Sampel kecil ini tidak menetapkan akurasi umum LLM.

Pengujian runtime memverifikasi kemampuan menjalankan versi lokal. Validasi normatif lengkap dan PDF final tetap mengikuti batas fitur versi editor yang dijelaskan pada aplikasi. Draf dan hasil AI tetap memerlukan review.

Verifikasi akhir: scripts/test-ai-desktop-portable.ps1 lulus 9 pemeriksaan dengan model Qwen lokal sungguhan, mencakup review/penerapan dua field, perlindungan nama TOE manual, edit manual setelah penerapan, login/logout dan batas origin. Laporan: .runtime/reports/local-ai-desktop-smoke.json. Seluruh server/worker QA dihentikan oleh skrip setelah pengujian; server utama tetap tersedia.
