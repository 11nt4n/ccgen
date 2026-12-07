# Uji bantuan AI dengan PRD dummy

Gunakan docs/contoh/PRD-DUMMY-NUSA-DOCUMENT-WORKSPACE.txt. Dokumen berisi produk dan organisasi fiktif untuk pengujian.

1. Buat pengajuan EAL1 khusus uji.
2. Tekan AI di kanan bawah halaman paket.
3. Unggah PRD dummy TXT.
4. Pilih bagian yang dibantu, lalu mulai bantuan.
5. Periksa usulan dan kutipan. Centang konfirmasi sebelum menerapkan.
6. Buka komponen ASE terkait untuk memeriksa dan mengedit isian.

PRD mendukung nama produk Nusa Document Workspace, versi 0.9.0, pengembang PT Contoh Rekayasa Nusantara, dan deskripsi pengelola dokumen desktop. PRD sengaja tidak menyediakan bukti implementasi fungsi keamanan, hasil uji, SFR atau sertifikasi. Dokumen ini tidak cukup untuk melengkapi seluruh EAL1.

Uji otomatis melalui browser dan MySQL QA terpisah:

    Set-Location -LiteralPath 'D:\1. Kuliah\0. PKL\ccgen'
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\test-web.ps1 -LiveAi

Harness mengisi sejumlah kolom dengan fixture sintetis untuk membatasi inferensi ke empat kolom yang didukung sumber dan satu kolom fungsi keamanan yang tidak didukung sumber. Fixture manual bukan keluaran AI atau bukti produk.

Uji memeriksa unggahan, kutipan, belum adanya perubahan sebelum review, konfirmasi sebelum penerapan, pelestarian isian manual, edit ulang hasil AI, serta klarifikasi ketika bukti keamanan tidak tersedia. Pengujian memakai model lokal nyata, bukan respons tiruan. Laporan ditulis pada .runtime/reports/dummy-prd-ai-*.json, termasuk ketika gagal. Nilai passed pada laporan harus diperiksa sebelum menyebut run tersebut lulus.
