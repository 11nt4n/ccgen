<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_curate_and_approve_catalog(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin')->value('id'));
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('catalog.standards.store'), ['name' => 'CC', 'version' => '2022 R1'])->assertForbidden();
        $this->actingAs($admin)->post(route('catalog.standards.store'), ['name' => 'CC', 'version' => '2022 R1'])->assertRedirect();
        $standard = (int) \DB::table('standards')->value('id');
        $this->actingAs($user)->get(route('catalog.index'))->assertOk()->assertDontSee('2022 R1');

        $this->actingAs($admin)->post(route('catalog.sources.store', $standard), [
            'title' => 'CC Part 2', 'source_type' => 'part2', 'uri' => 'https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART2R1.pdf',
        ])->assertRedirect();
        $source = (int) \DB::table('cc_sources')->value('id');
        $this->actingAs($admin)->post(route('catalog.approve', ['kind' => 'source', 'id' => $source]))->assertRedirect();
        $this->actingAs($admin)->post(route('catalog.approve', ['kind' => 'standard', 'id' => $standard]))->assertRedirect();
        $this->actingAs($user)->get(route('catalog.index'))->assertOk()->assertSee('2022 R1')->assertSee('CC Part 2');
    }
}
