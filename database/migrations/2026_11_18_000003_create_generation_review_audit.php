<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('version');
            $table->string('path');
            $table->char('sha256', 64)->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->unique(['name', 'version']);
        });
        Schema::create('generation_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('status')->default('queued')->index();
            $table->json('input_snapshot');
            $table->char('input_sha256', 64);
            $table->json('validation_report')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });
        Schema::create('generated_artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('generation_job_id')->constrained()->restrictOnDelete();
            $table->foreignId('document_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('template_version');
            $table->string('format');
            $table->string('disk')->default('private');
            $table->string('path');
            $table->char('sha256', 64);
            $table->unsignedBigInteger('size_bytes');
            $table->string('status')->default('draft')->index();
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });
        Schema::create('document_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_artifact_id')->constrained()->cascadeOnDelete();
            $table->string('section_key');
            $table->longText('content')->nullable();
            $table->string('status')->default('needs_review');
            $table->timestamps();
            $table->unique(['generated_artifact_id', 'section_key']);
        });
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'decision']);
        });
        Schema::create('approval_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('generated_artifact_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('decision');
            $table->text('comment')->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['project_id', 'created_at']);
        });
        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model');
            $table->string('prompt_version');
            $table->char('input_sha256', 64);
            $table->json('cited_sources')->nullable();
            $table->string('status');
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['ai_runs', 'audit_logs', 'approval_events', 'reviews', 'document_sections', 'generated_artifacts', 'generation_jobs', 'document_templates'] as $name) Schema::dropIfExists($name);
    }
};
