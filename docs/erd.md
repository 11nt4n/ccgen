# ERD awal

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : assigned
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : included
    users ||--o{ project_members : joins
    roles ||--o{ project_members : acts_as
    projects ||--o{ project_members : includes
    projects ||--|| toe_profiles : describes
    standards ||--o{ cc_sources : sourced_by
    standards ||--o{ eal_packages : defines
    standards ||--o{ sar_components : contains
    standards ||--o{ sfr_components : contains
    eal_packages ||--o{ eal_sar_mappings : maps
    sar_components ||--o{ eal_sar_mappings : mapped
    sfr_components ||--o{ sfr_dependencies : requires
    projects ||--o{ project_requirements : selects
    sfr_components ||--o{ project_requirements : base
    project_requirements ||--o{ sfr_operations : operated
    projects ||--o{ security_problems : defines
    projects ||--o{ security_objectives : defines
    projects ||--o{ toe_functions : defines
    projects ||--o{ trace_links : connects
    projects ||--o{ form_answers : answers
    form_definitions ||--o{ form_answers : defines
    projects ||--o{ evidence_files : stores
    evidence_files ||--o{ evidence_links : supports
    projects ||--o{ generation_jobs : requests
    generation_jobs ||--o{ generated_artifacts : creates
    document_templates ||--o{ generated_artifacts : renders
    generated_artifacts ||--o{ document_sections : contains
    document_sections ||--o{ reviews : reviewed
    generated_artifacts ||--o{ approval_events : approved
    projects ||--o{ audit_logs : records
    projects ||--o{ ai_runs : tracks
```

Setiap identifier konten memiliki unique key per proyek. FK langsung ada pada entitas yang relasinya tetap. `trace_links` dan `evidence_links` memakai beberapa FK nullable untuk hubungan bertipe; validasi tepat satu pasangan dan kesamaan proyek akan diimplementasikan sebelum tabel ini dipakai di Sprint 2–3.
