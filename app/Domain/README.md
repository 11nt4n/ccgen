# Batas modul

Kode domain yang sudah aktif ada di `Identity` dan `Projects`. Controller tetap di `app/Http`, model persistence di `app/Models`, dan policy di `app/Policies`. Layanan domain baru ditempatkan di sini agar aturan bisnis tidak menumpuk di controller atau komponen Livewire.

Modul berikutnya, sesuai PRD dan gate sprint: `StandardsCatalog`, `Requirements` (Sprint 1); `DynamicForms`, `Traceability` (Sprint 2); `Evidence`, `DocumentGeneration` (Sprint 3); `Review`, `Audit` (Sprint 4); `AiDrafting` (Sprint 5). Modul tersebut belum memiliki endpoint atau layanan agar fitur yang belum diuji tidak terbuka.
