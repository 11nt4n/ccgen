<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('standards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('version');
            $table->string('scheme')->nullable();
            $table->string('status')->default('draft');
            $table->date('effective_on')->nullable();
            $table->timestamps();
            $table->unique(['name', 'version', 'scheme']);
        });
        Schema::create('cc_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('source_type');
            $table->string('uri', 2048)->nullable();
            $table->string('sha256', 64)->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });
        Schema::create('eal_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->constrained()->restrictOnDelete();
            $table->string('identifier');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->unique(['standard_id', 'identifier']);
        });
        foreach (['sar_components', 'sfr_components'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('standard_id')->constrained()->restrictOnDelete();
                $table->foreignId('cc_source_id')->nullable()->constrained('cc_sources')->restrictOnDelete();
                $table->string('identifier');
                $table->string('title');
                $table->string('status')->default('draft');
                $table->timestamps();
                $table->unique(['standard_id', 'identifier']);
            });
        }
        Schema::create('eal_sar_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eal_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sar_component_id')->constrained()->restrictOnDelete();
            $table->foreignId('cc_source_id')->nullable()->constrained('cc_sources')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['eal_package_id', 'sar_component_id']);
        });
        Schema::create('sfr_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sfr_component_id')->constrained()->cascadeOnDelete();
            $table->foreignId('depends_on_id')->constrained('sfr_components')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['sfr_component_id', 'depends_on_id']);
        });
        Schema::create('project_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sfr_component_id')->constrained()->restrictOnDelete();
            $table->string('identifier');
            $table->string('status')->default('draft')->index();
            $table->text('rationale')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'identifier']);
        });
        Schema::create('sfr_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_requirement_id')->constrained()->cascadeOnDelete();
            $table->string('operation_type');
            $table->text('value');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });
        foreach (['security_problems', 'security_objectives', 'toe_functions'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->string('identifier');
                if ($name === 'security_problems') $table->string('problem_type');
                if ($name === 'security_objectives') $table->string('objective_type');
                $table->text('statement');
                $table->string('status')->default('draft')->index();
                $table->timestamps();
                $table->unique(['project_id', 'identifier']);
            });
        }
        Schema::create('trace_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('link_type');
            $table->foreignId('source_problem_id')->nullable()->constrained('security_problems')->cascadeOnDelete();
            $table->foreignId('source_objective_id')->nullable()->constrained('security_objectives')->cascadeOnDelete();
            $table->foreignId('source_requirement_id')->nullable()->constrained('project_requirements')->cascadeOnDelete();
            $table->foreignId('target_objective_id')->nullable()->constrained('security_objectives')->cascadeOnDelete();
            $table->foreignId('target_requirement_id')->nullable()->constrained('project_requirements')->cascadeOnDelete();
            $table->foreignId('target_function_id')->nullable()->constrained('toe_functions')->cascadeOnDelete();
            $table->text('rationale')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'link_type']);
        });
        Schema::create('form_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('section_key');
            $table->unsignedInteger('version');
            $table->json('schema');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->unique(['standard_id', 'section_key', 'version'], 'form_definition_version');
        });
        Schema::create('form_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('form_definition_id')->constrained()->restrictOnDelete();
            $table->json('answers');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['project_id', 'form_definition_id']);
        });
        Schema::create('evidence_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('disk')->default('private');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('pending')->index();
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });
        Schema::create('evidence_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evidence_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('security_problem_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('security_objective_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_requirement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('toe_function_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'evidence_file_id']);
        });
    }

    public function down(): void
    {
        foreach (['evidence_links', 'evidence_files', 'form_answers', 'form_definitions', 'trace_links', 'toe_functions', 'security_objectives', 'security_problems', 'sfr_operations', 'project_requirements', 'sfr_dependencies', 'eal_sar_mappings', 'sfr_components', 'sar_components', 'eal_packages', 'cc_sources', 'standards'] as $name) Schema::dropIfExists($name);
    }
};
