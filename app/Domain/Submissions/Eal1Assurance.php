<?php
namespace App\Domain\Submissions;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Eal1Assurance {
 public function definition(Project $project): array {
  $schema=app(StructuredDraft::class)->schema($project);
  abort_unless($schema['eal']==='EAL1',422,'Paket ini khusus pengajuan EAL1.');
  $config=require base_path('config/st/eal1-evidence.php');
  $package=$schema['assurance_package'] ?? require base_path('config/st/eal1.php');
  $map=['ASE_INT.1'=>'introduction','ASE_CCL.1'=>'conformance','ASE_OBJ.1'=>'objectives','ASE_ECD.1'=>'extended','ASE_REQ.1'=>'requirements','ASE_TSS.1'=>'specification'];
  $components=[];
  foreach($package['components'] as $component){
   $id=$component['id'];
   $definition=$config['components'][$id]??['fields'=>[],'reference'=>$schema['sections'][$map[$id]]['reference']];
   $review=$config['review_fields'];
   if($id==='ATE_IND.1')$review+=$config['independent_tests'];
   if($id==='AVA_VAN.1')$review+=$config['vulnerability_review'];
   if($id==='AGD_PRE.1')$review['preparation_trial']=['type'=>'textarea','required'=>true,'label'=>'Penerapan prosedur persiapan oleh evaluator dan hasilnya (AGD_PRE.1.2E)'];
   $attachment=fn($label)=>['type'=>'evidence','required'=>false,'label'=>$label];
   $components[$id]=$component+$definition+[
    'st_section'=>$map[$id]??null,
    'developer_fields'=>$definition['fields']+['developer_evidence'=>$attachment('Lampiran bukti pengembang')],
    'review_fields'=>$review+['review_evidence'=>$attachment('Lampiran laporan / log pemeriksaan')],
   ];
  }
  return ['version'=>$config['version'],'package'=>$package,'source'=>$config['source'],'components'=>$components];
 }
 public function state(Project $project): array {
  $definition=$this->definition($project);
  $st=app(StructuredDraft::class)->state($project);
  $drafts=DB::table('st_assurance_drafts')->where('project_id',$project->id)->get()->keyBy('component');
  foreach($definition['components'] as $id=>&$component){
   $record=$drafts->get($id);
   abort_if($record && $record->schema_version!==$definition['version'],409,'Versi form bukti berubah; hubungi administrator.');
   $values=$record?json_decode($record->values,true,512,JSON_THROW_ON_ERROR):[];
   $component['values']=$values; $component['revision']=$record?->revision??0;
   $component['developer_progress']=$component['st_section']
    ? ['completed'=>$st['sections'][$component['st_section']]['completed'],'total'=>$st['sections'][$component['st_section']]['total']]
    : $this->progress($component['developer_fields'],$values);
   $component['review_progress']=$this->progress($component['review_fields'],$values);
   $component['st_values']=$component['st_section']?$st['sections'][$component['st_section']]['values']:[];
   $component['st_fields']=$component['st_section']?$st['schema']['sections'][$component['st_section']]['fields']:[];
  }
  unset($component);
  return $definition;
 }
 private function progress(array $fields,array $values):array {
  $required=array_filter($fields,fn($f)=>$f['required']);
  return ['completed'=>count(array_filter($required,fn($f,$key)=>app(StructuredDraft::class)->complete($f,$values[$key]??null),ARRAY_FILTER_USE_BOTH)),'total'=>count($required)];
 }
 public function canReview(Project $project):bool {
  return Gate::allows('review',$project) && (int)auth()->id()!==(int)$project->created_by;
 }
 public function save(Project $project,string $component,string $lane,array $values,int $revision): void {
  $definition=$this->definition($project);
  $section=$definition['components'][$component]??abort(404);
  abort_unless(in_array($lane,['developer','review'],true),422);
  if($lane==='review')abort_unless($this->canReview($project),403,'Catatan review memerlukan anggota reviewer yang berbeda dari pembuat pengajuan.');
  else Gate::authorize('update',$project);
  $fields=$section[$lane.'_fields'];
  if(strlen(json_encode($values,JSON_THROW_ON_ERROR))>500000)throw ValidationException::withMessages(['values'=>'Isian terlalu besar.']);
  $rules=['values'=>['present','array:'.implode(',',array_keys($fields))]];
  foreach($fields as $key=>$field){
   if(!array_key_exists($key,$values))continue;
   if(in_array($field['type'],['table','evidence'],true)){
    if($values[$key]===null||$values[$key]==='')$values[$key]=[];
    $rules['values.'.$key]=['array','list','max:100'];
    if($field['type']==='table'){
     $rules['values.'.$key.'.*']=['array:'.implode(',',array_keys($field['columns']))];
     foreach($field['columns'] as $column=>$_)$rules['values.'.$key.'.*.'.$column]=['nullable','string','max:10000'];
    }else{
     $rules['values.'.$key.'.*']=['integer','distinct',\Illuminate\Validation\Rule::exists('evidence_files','id')->where('project_id',$project->id)];
    }
   }else{
    $values[$key]=$values[$key]??'';
    $rules['values.'.$key]=['nullable','string','max:20000'];
    if($field['type']==='select')$rules['values.'.$key][]=\Illuminate\Validation\Rule::in(array_merge([''],array_keys($field['options'])));
    if($field['type']==='date'&&$values[$key]!=='')$rules['values.'.$key][]='date_format:Y-m-d';
   }
  }
  validator(['values'=>$values],$rules)->validate();
  // Keep nullable cells consistent with the structured ST editor.
  foreach($values as $key=>&$value)if(($fields[$key]['type']??null)==='table')foreach($value as &$row)foreach($row as &$cell)$cell=$cell??'';
  unset($value,$row,$cell);
  DB::transaction(function()use($project,$component,$values,$revision,$definition,$lane){
   $locked=DB::table('projects')->where('id',$project->id)->lockForUpdate()->first();
   abort_unless((int)$locked->st_form_version_id===(int)$project->st_form_version_id,409,'Konfigurasi pengajuan berubah. Muat ulang.');
   $old=DB::table('st_assurance_drafts')->where('project_id',$project->id)->where('component',$component)->first();
   abort_unless(($old?->revision??0)===$revision,409,'Isian diubah pengguna lain. Salin isian Anda sebelum memuat ulang.');
   $json=json_encode(array_replace($old?json_decode($old->values,true):[],$values),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   $data=['schema_version'=>$definition['version'],'values'=>$json,'revision'=>$revision+1,'updated_by'=>auth()->id(),'updated_at'=>now()];
   if($old)DB::table('st_assurance_drafts')->where('id',$old->id)->update($data);
   else DB::table('st_assurance_drafts')->insert($data+['project_id'=>$project->id,'component'=>$component,'created_at'=>now()]);
   DB::table('st_assurance_history')->insert(['project_id'=>$project->id,'component'=>$component,'schema_version'=>$definition['version'],'values'=>$json,'revision'=>$revision+1,'actor_id'=>auth()->id(),'created_at'=>now()]);
   DB::table('audit_logs')->insert(['project_id'=>$project->id,'actor_id'=>auth()->id(),'action'=>'st.assurance.saved','subject_type'=>'assurance_component','subject_id'=>$old?->id,'metadata'=>json_encode(['component'=>$component,'lane'=>$lane,'revision'=>$revision+1]),'created_at'=>now()]);
  });
 }
}
