<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('st_ai_batches',function(Blueprint $t){
   $t->id();$t->foreignId('project_id')->constrained()->cascadeOnDelete();$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
   $t->foreignId('st_form_version_id')->constrained()->restrictOnDelete();$t->json('targets');$t->unsignedInteger('cursor')->default(0);
   $t->string('status',20)->default('queued');$t->string('error_message',500)->nullable();$t->timestamps();$t->index(['project_id','status']);
  });
  Schema::table('st_ai_suggestions',fn(Blueprint $t)=>$t->foreignId('batch_id')->nullable()->constrained('st_ai_batches')->cascadeOnDelete());
 }
 public function down(): void {
  Schema::table('st_ai_suggestions',fn(Blueprint $t)=>$t->dropConstrainedForeignId('batch_id'));
  Schema::dropIfExists('st_ai_batches');
 }
};
