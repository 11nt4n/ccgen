<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('st_form_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version');
            $table->string('eal', 8);
            $table->foreignId('eal_package_id')->constrained()->restrictOnDelete();
            $table->longText('schema');
            $table->char('sha256', 64);
            $table->json('sources');
            $table->timestamps();
            $table->unique(['version', 'eal']);
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('st_form_version_id')->nullable()->constrained('st_form_versions')->restrictOnDelete();
        });
        Schema::table('toe_profiles', fn (Blueprint $table) => $table->string('contact_person')->nullable());
        Schema::create('st_section_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('section_key');
            $table->json('values');
            $table->unsignedInteger('revision')->default(0);
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'section_key']);
        });
        Schema::create('st_draft_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('section_key');
            $table->unsignedInteger('revision');
            $table->json('values');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->unique(['project_id', 'section_key', 'revision']);
        });
        Schema::create('st_editor_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('section_key');
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
        });
        $now = now();
        $standardId = DB::table('standards')->where('name', 'CC:2022')->where('version', 'Revision 1')->where('scheme', 'CCRA')->value('id') ?? DB::table('standards')->insertGetId(['name' => 'CC:2022', 'version' => 'Revision 1', 'scheme' => 'CCRA', 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now]);
        $base = require base_path('config/st/v1.php');
        $sources = json_decode(file_get_contents(base_path('reference/cc2022-r1/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
        $packages = [
            'EAL1' => ['ADV_FSP.1','AGD_OPE.1','AGD_PRE.1','ALC_CMC.1','ALC_CMS.1','ASE_CCL.1','ASE_ECD.1','ASE_INT.1','ASE_OBJ.1','ASE_REQ.1','ASE_TSS.1','ATE_IND.1','AVA_VAN.1'],
            'EAL2' => ['ADV_ARC.1','ADV_FSP.2','ADV_TDS.1','AGD_OPE.1','AGD_PRE.1','ALC_CMC.2','ALC_CMS.2','ALC_DEL.1','ASE_CCL.1','ASE_ECD.1','ASE_INT.1','ASE_OBJ.2','ASE_REQ.2','ASE_SPD.1','ASE_TSS.1','ATE_COV.1','ATE_FUN.1','ATE_IND.2','AVA_VAN.2'],
        ];
        foreach ($packages as $eal => $components) {
            $packageId = DB::table('eal_packages')->where('standard_id', $standardId)->where('identifier', $eal)->value('id') ?? DB::table('eal_packages')->insertGetId(['standard_id' => $standardId, 'identifier' => $eal, 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now]);
            $schema = $base + ['eal' => $eal, 'baseline_sars' => $components, 'baseline_source' => 'CC:2022 Part 5, '.($eal === 'EAL1' ? 'Table 2, p.15' : 'Table 3, p.16')];
            foreach ($schema['sections'] as $key => &$section) {
                if (isset($section['eals']) && !in_array($eal, $section['eals'], true)) { unset($schema['sections'][$key]); continue; }
                if ($eal === 'EAL1' && $key === 'objectives') { $section['component'] = 'ASE_OBJ.1'; $section['title'] = 'Security Objectives for the Operational Environment'; $section['fields']['environment']['optional_columns'] = ['basis','rationale']; $section['fields']['environment']['require_optional_when'] = ['optional_spd','yes']; $section['fields']['mapping_rationale']['when'] = ['optional_spd','yes']; }
                if ($eal === 'EAL1' && $key === 'requirements') { $section['component'] = 'ASE_REQ.1'; }
                $section['fields'] = array_filter($section['fields'], fn ($f) => !isset($f['eals']) || in_array($eal, $f['eals'], true));
            }
            unset($section);
            $json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            DB::table('st_form_versions')->insert(['version' => $base['version'], 'eal' => $eal, 'eal_package_id' => $packageId, 'schema' => $json, 'sha256' => hash('sha256', $json), 'sources' => json_encode($sources), 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('st_editor_positions');
        Schema::dropIfExists('st_draft_history');
        Schema::dropIfExists('st_section_drafts');
        Schema::table('projects', fn (Blueprint $table) => $table->dropConstrainedForeignId('st_form_version_id'));
        Schema::dropIfExists('st_form_versions');
        Schema::table('toe_profiles', fn (Blueprint $table) => $table->dropColumn('contact_person'));
        // Reference metadata is retained; rollback never deletes pre-existing catalogue content.
    }
};