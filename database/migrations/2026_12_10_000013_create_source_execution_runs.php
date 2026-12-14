<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('st_source_runs',function(Blueprint $t){
  $t->id();$t->foreignId('project_id')->constrained()->cascadeOnDelete();$t->foreignId('document_id')->constrained('st_ai_documents')->restrictOnDelete();$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
  $t->string('runtime',20);$t->json('command');$t->string('status',20);$t->integer('exit_code')->nullable();$t->text('error')->nullable();$t->longText('output')->nullable();$t->foreignId('evidence_document_id')->nullable()->constrained('st_ai_documents')->nullOnDelete();$t->timestamps();$t->index(['project_id','status']);
 });}
 public function down(): void {Schema::dropIfExists('st_source_runs');}
};