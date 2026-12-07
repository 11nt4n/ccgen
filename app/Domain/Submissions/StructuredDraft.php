<?php

namespace App\Domain\Submissions;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StructuredDraft
{
    public function schema(Project $project): array
    {
        $version = DB::table('st_form_versions')->find($project->st_form_version_id);
        abort_unless($version, 409, 'Pengajuan belum memakai form dinamis.');
        abort_unless(hash_equals($version->sha256, hash('sha256', $version->schema)), 409, 'Integritas konfigurasi form tidak cocok.');
        return json_decode($version->schema, true, 512, JSON_THROW_ON_ERROR);
    }

    public function state(Project $project): array
    {
        $schema = $this->schema($project);
        $drafts = DB::table('st_section_drafts')->where('project_id', $project->id)->get()->keyBy('section_key');
        $sections = []; $done = 0; $total = 0;
        foreach ($schema['sections'] as $key => $section) {
            $record = $drafts->get($key);
            $values = $record ? json_decode($record->values, true) : [];
            $missing = []; $completed = 0; $applicable = 0;
            foreach ($section['fields'] as $fieldKey => $field) {
                if (!$this->applicable($field, $values) || !$field['required']) continue;
                $applicable++;
                $effective = $field;
                if (isset($effective['require_optional_when']) && ($values[$effective['require_optional_when'][0]] ?? null) === $effective['require_optional_when'][1]) unset($effective['optional_columns']);
                if ($this->complete($effective, $values[$fieldKey] ?? null)) $completed++;
                else $missing[] = ['field' => $fieldKey, 'label' => $field['label'], 'section' => $key];
            }
            $done += $completed; $total += $applicable;
            $sections[$key] = ['values' => $values, 'revision' => $record?->revision ?? 0,
                'saved_at' => $record?->updated_at, 'completed' => $completed, 'total' => $applicable,
                'progress' => $applicable ? (int) round(100 * $completed / $applicable) : 0,
                'status' => !$values ? 'not_started' : ($missing ? 'incomplete' : 'fields_complete'), 'missing' => $missing];
        }
        return ['schema' => $schema, 'sections' => $sections, 'completed' => $done, 'total' => $total,
            'progress' => $total ? (int) round(100 * $done / $total) : 0,
            'ready' => false, 'blockers' => [
                'Katalog lengkap Part 2, operasi SFR dan pemeriksaan dependency belum tervalidasi pada versi form ini.',
                'Coverage problem/objective/SFR/TSS, extended components serta conformance memerlukan validasi lanjutan dan penilaian evaluator.',
            ]];
    }

    public function applicable(array $field, array $values): bool
    {
        return !isset($field['when']) || ($values[$field['when'][0]] ?? null) === $field['when'][1];
    }

    private function validText(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && !preg_match('/^(?:\[.*\]|tbd|todo|n\/?a|placeholder|to be completed|requires confirmation|requires evaluator review|[-.]+)$/i', trim($value));
    }

    public function complete(array $field, mixed $value): bool
    {
        if ($field['type'] === 'table') {
            if (!is_array($value) || !$value) return false;
            foreach ($value as $row) {
                if (!is_array($row)) return false;
                foreach ($field['columns'] as $key => $_) if (!in_array($key, $field['optional_columns'] ?? [], true) && !$this->validText($row[$key] ?? null)) return false;
            }
            return true;
        }
        if (!$this->validText($value)) return false;
        if ($field['type'] === 'select') return array_key_exists($value, $field['options']);
        if ($field['type'] === 'date') { $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value); return $date && $date->format('Y-m-d') === $value; }
        return true;
    }

    public function save(Project $project, string $key, array $values, int $revision, int $actor): array
    {
        $schema = $this->schema($project);
        $section = $schema['sections'][$key] ?? abort(422, 'Section tidak berlaku untuk EAL ini.');
        if (strlen(json_encode($values)) > 500000) throw ValidationException::withMessages(['values' => 'Section terlalu besar.']);
        foreach ($values as $name => $value) {
            $field = $section['fields'][$name] ?? null;
            if (!$field) throw ValidationException::withMessages(['values' => 'Field tidak dikenal.']);
            if ($value === null && $field['type'] !== 'table') $values[$name] = $value = '';
            if ($field['type'] === 'table') {
                if (is_array($value)) {
                    foreach ($value as $index => $row) if (is_array($row)) {
                        foreach ($row as $column => $cell) if ($cell === null) $value[$index][$column] = '';
                    }
                    $values[$name] = $value;
                }
                if (!is_array($value) || !array_is_list($value) || count($value) > 100) throw ValidationException::withMessages(['values.'.$name => 'Maksimal 100 baris per tabel.']);
                foreach ($value as $row) {
                    if (!is_array($row) || array_diff(array_keys($row), array_keys($field['columns']))) throw ValidationException::withMessages(['values.'.$name => 'Kolom tidak valid.']);
                    foreach ($row as $cell) if (!is_string($cell) || mb_strlen($cell) > 10000) throw ValidationException::withMessages(['values.'.$name => 'Nilai tabel tidak valid.']);
                }
            } elseif (!is_string($value) || mb_strlen($value) > 20000 || ($field['type'] === 'select' && $value !== '' && !array_key_exists($value, $field['options']))) {
                throw ValidationException::withMessages(['values.'.$name => 'Nilai field tidak valid.']);
            }
        }
        DB::transaction(function () use ($project, $key, $values, $revision, $actor) {
            $lockedProject = DB::table('projects')->where('id', $project->id)->lockForUpdate()->first();
            abort_unless((int)$lockedProject->st_form_version_id === (int)$project->st_form_version_id, 409, 'Konfigurasi EAL berubah. Muat ulang sebelum menyimpan.');
            $current = DB::table('st_section_drafts')->where('project_id', $project->id)->where('section_key', $key)->first();
            abort_unless(($current?->revision ?? 0) === $revision, 409, 'Draf berubah di perangkat atau tab lain. Salin isian Anda sebelum memuat ulang.');
            $new = json_encode(array_replace($current ? json_decode($current->values, true) : [], $values), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $data = ['values' => $new, 'revision' => $revision + 1, 'updated_by' => $actor, 'updated_at' => now()];
            if ($current) DB::table('st_section_drafts')->where('id', $current->id)->update($data);
            else DB::table('st_section_drafts')->insert($data + ['project_id' => $project->id, 'section_key' => $key, 'created_at' => now()]);
            DB::table('st_draft_history')->insert(['project_id' => $project->id, 'section_key' => $key, 'revision' => $revision + 1, 'values' => $new, 'actor_id' => $actor, 'created_at' => now()]);
            DB::table('projects')->where('id', $project->id)->update(['updated_at' => now()]);
            DB::table('audit_logs')->insert(['project_id' => $project->id, 'actor_id' => $actor, 'action' => 'st.structured.saved', 'subject_type' => 'section', 'subject_id' => $current?->id, 'created_at' => now()]);
        });
        return $this->state($project);
    }
}