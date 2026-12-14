<?php
namespace App\Domain\Submissions;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
class StBatchAssistant {
 public const STARTER=['st_title','developer','product_name','product_version','description','purpose','users','toe_type','deployment','physical_scope','logical_scope','evaluated_configuration'];
 public static function empty(mixed $value): bool {return $value===null||$value===[]||(is_string($value)&&trim($value)==='');}
 public static function fingerprint(mixed $value,array $field): string {
  return hash('sha256',json_encode($value??($field['type']==='table'?[]:''),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
 }
 public function targets(array $state,string $scope): array {
  $targets=[];
  foreach($state['schema']['sections'] as $section=>$definition){
   if(!in_array($scope,['starter','all'],true)&&$scope!==$section)continue;
   foreach($definition['fields'] as $key=>$field){
    if($scope==='starter'&&($section!=='introduction'||!in_array($key,self::STARTER,true)))continue;
    $values=$state['sections'][$section]['values'];
    if(!app(StructuredDraft::class)->applicable($field,$values)||!self::empty($values[$key]??null))continue;
    $targets[]=['section'=>$section,'field'=>$key];
   }
  }return $targets;
 }
 public function state(Project $project,?int $batchId=null): array {
  $state=app(StructuredDraft::class)->state($project);
  $batches=DB::table('st_ai_batches')->where('project_id',$project->id)->latest('id')->limit(8)->get(['id','status','cursor','created_at']);
  $batch=$batchId?DB::table('st_ai_batches')->where('project_id',$project->id)->where('id',$batchId)->first():DB::table('st_ai_batches')->where('project_id',$project->id)->latest('id')->first();
  if($batchId&&!$batch)abort(404);
  $runs=$batch?DB::table('st_ai_suggestions')->where('project_id',$project->id)->where('batch_id',$batch->id)->orderBy('id')->get():collect();
  $items=$runs->map(function($run)use($state,$project){
   $field=$state['schema']['sections'][$run->section_key]['fields'][$run->field_key]??null;
   $snapshot=json_decode($run->input_snapshot,true);$result=json_decode($run->result??'null',true);
   $current=$state['sections'][$run->section_key]['values'][$run->field_key]??null;
   $unchanged=$field&&hash_equals($snapshot['base_value_hash']??'',self::fingerprint($current,$field));
   return ['id'=>$run->id,'section'=>$run->section_key,'field'=>$run->field_key,'label'=>$field['label']??$run->field_key,
    'section_title'=>$state['schema']['sections'][$run->section_key]['title']??$run->section_key,
    'status'=>$run->status,'result'=>$result,'error'=>$run->error_message,'applied'=>(bool)$run->applied_at,
    'can_apply'=>$run->status==='completed'&&($result['applicable']??false)&&!$run->applied_at&&$unchanged&&self::empty($current)&&$field&&app(StructuredDraft::class)->applicable($field,$state['sections'][$run->section_key]['values'])&&app(LocalAssistant::class)->sourcesActive($project->id,$snapshot)&&(int)$project->st_form_version_id===(int)$run->st_form_version_id];
  })->values();
  return ['sandbox'=>app(SourceSandbox::class)->health(),'executions'=>DB::table('st_source_runs')->where('project_id',$project->id)->latest('id')->limit(5)->get(['id','document_id','runtime','status','exit_code','error','evidence_document_id']),'documents'=>DB::table('st_ai_documents')->where('project_id',$project->id)->whereNull('deleted_at')->latest('id')->get(['id','name','kind','chunk_count','extraction_notice','source_type','analysis_report']),
   'health'=>\Illuminate\Support\Facades\Cache::remember('st-ai-health:'.hash('sha256',json_encode([config('services.ai.enabled'),config('services.ai.ollama_url'),config('services.ai.model')])),now()->addSeconds(15),fn()=>app(LocalAssistant::class)->health()),'scopes'=>collect($state['schema']['sections'])->map(fn($s)=>$s['title'])->all(),
   'counts'=>array_merge(['starter'=>count($this->targets($state,'starter')),'all'=>count($this->targets($state,'all'))],collect($state['schema']['sections'])->map(fn($s,$key)=>count($this->targets($state,$key)))->all()),
   'batches'=>$batches,'batch'=>$batch?['id'=>$batch->id,'status'=>$batch->status,'processed'=>$batch->cursor,'total'=>count(json_decode($batch->targets,true)),'error'=>$batch->error_message]:null,
   'items'=>$items,'revisions'=>collect($state['sections'])->map(fn($s)=>$s['revision'])->all()];
 }
}
