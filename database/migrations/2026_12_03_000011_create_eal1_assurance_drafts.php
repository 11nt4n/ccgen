<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('st_assurance_drafts',function(Blueprint $table){
   $table->id(); $table->foreignId('project_id')->constrained()->cascadeOnDelete();
   $table->string('component',32); $table->string('schema_version',60);
   $table->json('values'); $table->unsignedInteger('revision')->default(0);
   $table->foreignId('updated_by')->constrained('users')->restrictOnDelete(); $table->timestamps();
   $table->unique(['project_id','component']);
  });
  Schema::create('st_assurance_history',function(Blueprint $table){
   $table->id(); $table->foreignId('project_id')->constrained()->cascadeOnDelete();
   $table->string('component',32); $table->string('schema_version',60);
   $table->json('values'); $table->unsignedInteger('revision');
   $table->foreignId('actor_id')->constrained('users')->restrictOnDelete(); $table->timestamp('created_at');
   $table->unique(['project_id','component','revision']);
  });
 }
 public function down(): void { Schema::dropIfExists('st_assurance_history'); Schema::dropIfExists('st_assurance_drafts'); }
};
