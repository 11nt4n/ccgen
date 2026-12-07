<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'standard_id')) {
            Schema::table('projects', fn (Blueprint $table) => $table->foreignId('standard_id')->nullable()->constrained('standards')->restrictOnDelete());
        }
        if (! Schema::hasColumn('projects', 'eal_package_id')) {
            Schema::table('projects', fn (Blueprint $table) => $table->foreignId('eal_package_id')->nullable()->constrained('eal_packages')->restrictOnDelete());
        }
    }

    public function down(): void
    {
        // Retain target selections: these columns may predate this compatibility migration.
        // Removing them requires a separate migration after a data-retention decision.
    }
};
