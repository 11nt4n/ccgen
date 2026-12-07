<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
 public function up(): void {
  DB::transaction(function () {
   $old = DB::table('st_form_versions')->where('eal','EAL1')->where('version','cc2022-r1-form-2')->first();
   if (!$old) { throw new RuntimeException('Missing EAL1 source form snapshot.'); }
   if (!hash_equals($old->sha256, hash('sha256',$old->schema))) { throw new RuntimeException('EAL1 source form integrity check failed.'); }
   $package = require base_path('config/st/eal1.php');
   $schema = json_decode($old->schema,true,512,JSON_THROW_ON_ERROR);
   $schema['version'] = 'cc2022-r1-eal1-form-3';
   $schema['assurance_package'] = $package;
   $schema['baseline_sars'] = array_column($package['components'],'id');
   $schema['baseline_source'] = $package['source'];
   $schema['sections']['requirements']['title'] = 'Stated Security Requirements';
   $json = json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   $existing = DB::table('st_form_versions')->where('version',$schema['version'])->where('eal','EAL1')->first();
   if ($existing && !hash_equals($existing->sha256,hash('sha256',$json))) { throw new RuntimeException('EAL1 target snapshot differs.'); }
   $id = $existing?->id ?? DB::table('st_form_versions')->insertGetId([
    'version'=>$schema['version'],'eal'=>'EAL1','eal_package_id'=>$old->eal_package_id,
    'schema'=>$json,'sha256'=>hash('sha256',$json),'sources'=>$old->sources,'created_at'=>now(),'updated_at'=>now(),
   ]);
   $oldIds = DB::table('st_form_versions')->where('eal','EAL1')->where('eal_package_id',$old->eal_package_id)->whereIn('version',['cc2022-r1-form-1','cc2022-r1-form-2'])->pluck('id');
   foreach (DB::table('projects')->whereIn('st_form_version_id',$oldIds)->get() as $project) {
    DB::table('projects')->where('id',$project->id)->update(['st_form_version_id'=>$id,'updated_at'=>now()]);
    DB::table('audit_logs')->insert([
     'project_id'=>$project->id,'action'=>'st.form.upgraded','subject_type'=>'st_form_version','subject_id'=>$id,
     'metadata'=>json_encode(['previous_version_id'=>$project->st_form_version_id,'draft_values_preserved'=>true]),'created_at'=>now(),
    ]);
   }
  });
 }
 public function down(): void {
  // Preserve versioned snapshots and authored content.
 }
};
