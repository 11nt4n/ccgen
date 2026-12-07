<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_is_off_and_private_storage_cannot_be_served_directly(): void
    {
        $this->assertFalse(config('features.ai_enabled'));
        $this->assertFalse(config('filesystems.disks.private.serve'));
    }

    public function test_seed_contains_no_unverified_cc_catalog(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('standards', 1);
        $this->assertDatabaseHas('standards', ['name' => 'CC:2022', 'version' => 'Revision 1']);
        $this->assertDatabaseCount('st_form_versions', 5);
        $this->assertDatabaseCount('sar_components', 0);
        $this->assertDatabaseCount('sfr_components', 0);
    }
}
