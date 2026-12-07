<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  DB::transaction(function () {
   $additions=require base_path('config/st/authoring-v2.php');
   foreach(DB::table('st_form_versions')->where('version','cc2022-r1-form-1')->get() as $old){
    $schema=json_decode($old->schema,true,512,JSON_THROW_ON_ERROR);
    $schema['version']='cc2022-r1-form-2';
    foreach($additions as $section=>$fields) foreach($fields as $key=>$field){
     if(isset($field['eals'])&&!in_array($schema['eal'],$field['eals'],true)) continue;
     $schema['sections'][$section]['fields'][$key]=$field;
    }
    $json=json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $id=DB::table('st_form_versions')->insertGetId(['version'=>$schema['version'],'eal'=>$old->eal,'eal_package_id'=>$old->eal_package_id,'schema'=>$json,'sha256'=>hash('sha256',$json),'sources'=>$old->sources,'created_at'=>now(),'updated_at'=>now()]);
    foreach(DB::table('projects')->where('st_form_version_id',$old->id)->get() as $project){
     DB::table('projects')->where('id',$project->id)->update(['st_form_version_id'=>$id,'updated_at'=>now()]);
     DB::table('audit_logs')->insert(['project_id'=>$project->id,'action'=>'st.form.upgraded','subject_type'=>'st_form_version','subject_id'=>$id,'metadata'=>json_encode(['previous_version_id'=>$old->id,'draft_values_preserved'=>true]),'created_at'=>now()]);
    }
   }
  });
 }
 public function down(): void {
  // Retain populated snapshots: downgrading would hide authored content.
 }
};