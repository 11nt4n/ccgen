<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('st_ai_documents',function(Blueprint $t){
   $t->id();$t->foreignId('project_id')->constrained()->cascadeOnDelete();$t->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
   $t->string('name');$t->string('path');$t->string('kind',20);$t->char('sha256',64);$t->unsignedInteger('size_bytes');
   $t->unsignedInteger('chunk_count');$t->string('extraction_notice',500)->nullable();$t->timestamps();$t->softDeletes();$t->index(['project_id','deleted_at']);
  });
  Schema::create('st_ai_chunks',function(Blueprint $t){
   $t->id();$t->foreignId('document_id')->constrained('st_ai_documents')->cascadeOnDelete();$t->string('locator');$t->text('content');$t->unsignedInteger('ordinal');$t->unique(['document_id','ordinal']);
  });
  Schema::create('st_ai_suggestions',function(Blueprint $t){
   $t->id();$t->foreignId('project_id')->constrained()->cascadeOnDelete();$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
   $t->foreignId('st_form_version_id')->constrained()->restrictOnDelete();$t->string('section_key');$t->string('field_key');$t->unsignedInteger('base_revision');
   $t->string('model');$t->string('prompt_version');$t->string('status',20);$t->longText('input_snapshot');$t->char('input_sha256',64);
   $t->json('result')->nullable();$t->string('error_message',500)->nullable();$t->timestamp('applied_at')->nullable();$t->timestamps();$t->index(['project_id','status']);
  });
 }
 public function down(): void {Schema::dropIfExists('st_ai_suggestions');Schema::dropIfExists('st_ai_chunks');Schema::dropIfExists('st_ai_documents');}
};
