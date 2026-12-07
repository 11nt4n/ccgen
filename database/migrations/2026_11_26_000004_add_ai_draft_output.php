<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->string('section_key')->nullable();
            $table->json('input_snapshot')->nullable();
            $table->longText('draft_text')->nullable();
            $table->text('error_message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_runs', fn (Blueprint $table) => $table->dropColumn(['section_key', 'input_snapshot', 'draft_text', 'error_message']));
    }
};
