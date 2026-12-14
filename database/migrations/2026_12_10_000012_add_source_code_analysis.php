<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('st_ai_documents',function(Blueprint $t){$t->string('source_type',20)->default('document');$t->json('analysis_report')->nullable();});}
 public function down(): void {Schema::table('st_ai_documents',fn(Blueprint $t)=>$t->dropColumn(['source_type','analysis_report']));}
};