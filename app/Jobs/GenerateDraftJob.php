<?php

namespace App\Jobs;

use App\Http\Controllers\WorkbenchController;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class GenerateDraftJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public function __construct(public int $generationJobId) {}

    public function handle(): void
    {
        $job = DB::table('generation_jobs')->where('id', $this->generationJobId)->first();
        if (! $job || DB::table('generated_artifacts')->where('generation_job_id', $this->generationJobId)->exists()) return;
        if (! hash_equals($job->input_sha256, hash('sha256', $job->input_snapshot))) {
            throw new \RuntimeException('Snapshot input tidak cocok dengan hash tersimpan.');
        }
        $data = json_decode($job->input_snapshot, true, 512, JSON_THROW_ON_ERROR);
        DB::table('generation_jobs')->where('id', $job->id)->update(['status' => 'processing', 'updated_at' => now()]);

        $word = new PhpWord();
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(11);
        $word->addTitleStyle(1, ['bold' => true, 'size' => 18]);
        $word->addTitleStyle(2, ['bold' => true, 'size' => 14]);
        $section = $word->addSection();
        $section->addTitle('DRAF SECURITY TARGET', 1);
        $section->addText($data['project']['name']);
        $section->addText('TOE: '.($data['toe']['name'] ?? 'Belum diisi'));
        $section->addText('Versi TOE: '.($data['toe']['version'] ?? 'Belum diisi'));
        $section->addText('Pengembang: '.($data['toe']['developer'] ?? 'Belum diisi'));
        $section->addText('Draf untuk tinjauan internal. Tidak menyatakan sertifikasi.');
        foreach (WorkbenchController::SECTIONS as $key => $heading) {
            $section->addTitle($heading, 2);
            $body = trim($data['sections'][$key] ?? '');
            foreach (preg_split('/\R/', $body ?: 'Belum diisi; perlu tinjauan.') as $line) {
                $section->addText($line === '' ? ' ' : $line);
            }
            if ($key === 'security_problem') $this->appendItems($section, 'Masalah keamanan', $data['problems']);
            if ($key === 'objectives') $this->appendItems($section, 'Tujuan keamanan', $data['objectives']);
            if ($key === 'requirements') {
                $section->addText('SFR yang dipilih:');
                foreach ($data['requirements'] as $item) {
                    $section->addText($item['identifier'].' / '.$item['sfr_identifier'].' — '.$item['sfr_title'].' ('.$item['standard'].' '.$item['version'].')');
                }
            }
            if ($key === 'specification') $this->appendItems($section, 'Fungsi TOE', $data['functions']);
            if ($key === 'rationale') $section->addText('Hubungan keterlacakan tercatat: '.count($data['trace_links']));
        }
        $report = json_decode($job->validation_report ?? '{}', true);
        if (! empty($report['blockers'])) {
            $section->addTitle('Hal yang perlu dilengkapi', 2);
            foreach ($report['blockers'] as $blocker) $section->addText('• '.$blocker);
        }

        $disk = Storage::disk('private');
        $path = 'projects/'.$job->project_id.'/artifacts/st-'.$job->id.'.docx';
        $disk->makeDirectory(dirname($path));
        IOFactory::createWriter($word, 'Word2007')->save($disk->path($path));
        $hash = hash_file('sha256', $disk->path($path));
        DB::transaction(function () use ($job, $data, $disk, $path, $hash) {
            $artifactId = DB::table('generated_artifacts')->insertGetId([
                'project_id' => $job->project_id, 'generation_job_id' => $job->id,
                'template_version' => 'builtin-1', 'format' => 'docx', 'disk' => 'private',
                'path' => $path, 'sha256' => $hash, 'size_bytes' => $disk->size($path),
                'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (WorkbenchController::SECTIONS as $key => $heading) {
                DB::table('document_sections')->insert([
                    'generated_artifact_id' => $artifactId, 'section_key' => $key,
                    'content' => $data['sections'][$key] ?? null, 'status' => 'needs_review',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('generation_jobs')->where('id', $job->id)->update(['status' => 'completed', 'updated_at' => now()]);
            DB::table('audit_logs')->insert([
                'project_id' => $job->project_id, 'actor_id' => $job->requested_by,
                'action' => 'document.generated', 'subject_type' => 'generated_artifact',
                'subject_id' => $artifactId, 'created_at' => now(),
            ]);
        });
    }

    private function appendItems($section, string $heading, array $items): void
    {
        $section->addText($heading.':');
        foreach ($items as $item) $section->addText($item['identifier'].' — '.$item['statement']);
    }

    public function failed(\Throwable $error): void
    {
        DB::table('generation_jobs')->where('id', $this->generationJobId)->update([
            'status' => 'failed', 'updated_at' => now(),
        ]);
    }
}
