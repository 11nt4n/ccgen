<?php
namespace App\Jobs;
use App\Domain\Submissions\LocalAssistant;
use App\Domain\Submissions\StBatchAssistant;
use App\Domain\Submissions\StructuredDraft;
use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
class FillStBatch implements ShouldQueue {
 use Queueable;
 public int $timeout=1500;public int $tries=1;
 public function __construct(public int $batchId){$this->onQueue('ai');}
 public function handle(LocalAssistant $assistant): void {
  $batch=DB::table('st_ai_batches')->find($this->batchId);
  if(!$batch||$batch->status!=='queued')return;
  abort_unless(config('services.ai.enabled'),503);
  $project=Project::findOrFail($batch->project_id);
  if((int)$project->st_form_version_id!==(int)$batch->st_form_version_id)throw new \RuntimeException('Form changed');
  $targets=json_decode($batch->targets,true);$group=array_slice($targets,$batch->cursor,3);
  if(!$group){DB::table('st_ai_batches')->where('id',$batch->id)->whereIn('status',['queued','processing'])->update(['status'=>'completed','updated_at'=>now()]);return;}
  if(!DB::table('st_ai_batches')->where('id',$batch->id)->where('status','queued')->where('cursor',$batch->cursor)->update(['status'=>'processing','updated_at'=>now()]))return;
  $state=app(StructuredDraft::class)->state($project);$snapshots=[];$ids=[];$properties=[];$sources=[];
  foreach($group as $target){
   $field=$state['schema']['sections'][$target['section']]['fields'][$target['field']];
   $values=$state['sections'][$target['section']]['values'];
   if(!StBatchAssistant::empty($values[$target['field']]??null)||!app(StructuredDraft::class)->applicable($field,$values))continue;
   $snapshot=$assistant->snapshot($project,$target['section'],$target['field']);
   $snapshot['base_value_hash']=StBatchAssistant::fingerprint($values[$target['field']]??null,$field);
   $json=json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   $alias='field_'.count($snapshots);$snapshots[$alias]=$snapshot;$properties[$alias]=$assistant->outputSchema($field,$snapshot['sources']);
   foreach($snapshot['sources'] as $source)$sources[$source['chunk_id']]=$source;
   $ids[$alias]=DB::table('st_ai_suggestions')->insertGetId(['project_id'=>$project->id,'requested_by'=>$batch->requested_by,'st_form_version_id'=>$batch->st_form_version_id,'section_key'=>$target['section'],'field_key'=>$target['field'],'base_revision'=>$snapshot['base_revision'],'model'=>config('services.ai.model'),'prompt_version'=>'st-batch-v2','status'=>'processing','batch_id'=>$batch->id,'input_snapshot'=>$json,'input_sha256'=>hash('sha256',$json),'created_at'=>now(),'updated_at'=>now()]);
  }
  if($snapshots){
   $schema=['type'=>'object','properties'=>$properties,'required'=>array_keys($properties),'additionalProperties'=>false];
   $fields=[];foreach($snapshots as $alias=>$snapshot)$fields[$alias]=['section'=>$snapshot['section'],'field'=>$snapshot['field'],'definition'=>$snapshot['definition'],'allowed_chunk_ids'=>array_column($snapshot['sources'],'chunk_id')];
   $response=Http::connectTimeout(10)->timeout(1400)->post(rtrim(config('services.ai.ollama_url'),'/').'/api/chat',[
    'model'=>config('services.ai.model'),'stream'=>false,'think'=>false,'keep_alive'=>'2m','format'=>$schema,
    'messages'=>[
     ['role'=>'system','content'=>$assistant->systemPrompt()],
     ['role'=>'user','content'=>json_encode(['eal'=>$state['schema']['eal'],'fields'=>$fields,'sources'=>array_values($sources)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)],
    ],'options'=>['temperature'=>0.1,'num_ctx'=>8192,'num_predict'=>1800,'num_thread'=>4],
   ])->throw()->json();
   $results=$assistant->decodeResponse($response);
   foreach($snapshots as $alias=>$snapshot){
    try{
     if(!$assistant->sourcesActive($project->id,$snapshot))throw new \RuntimeException('Source removed');
     $value=$assistant->validateResult($results[$alias]??[],$snapshot);
     DB::table('st_ai_suggestions')->where('id',$ids[$alias])->update(['status'=>'completed','result'=>json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'updated_at'=>now()]);
    }catch(\Throwable $validationError){
     \Illuminate\Support\Facades\Log::warning('AI proposal rejected',['run_id'=>$ids[$alias],'field'=>$snapshot['field'],'reason'=>$validationError->getMessage()]);
     // Private diagnostics only; rejected model output is never returned as an applicable proposal.
     \Illuminate\Support\Facades\Storage::disk('private')->put('ai-rejections/'.$ids[$alias].'.json',json_encode(['reason'=>$validationError->getMessage(),'field'=>$snapshot['field'],'result'=>$results[$alias]??null],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
     DB::table('st_ai_suggestions')->where('id',$ids[$alias])->update(['status'=>'failed','error_message'=>'Usulan tidak lolos pemeriksaan format / kutipan. Field tetap dapat diisi manual.','updated_at'=>now()]);
    }
   }
  }
  $continue=DB::transaction(function()use($batch,$group,$targets){
   $current=DB::table('st_ai_batches')->where('id',$batch->id)->lockForUpdate()->first();
   if(!in_array($current->status,['queued','processing'],true))return false;
   $cursor=$batch->cursor+count($group);$more=$cursor<count($targets);
   DB::table('st_ai_batches')->where('id',$batch->id)->update(['cursor'=>$cursor,'status'=>$more?'queued':'completed','updated_at'=>now()]);
   return $more;
  });
  if($continue)self::dispatch($batch->id);
 }
 public function failed(\Throwable $error): void {
  DB::table('st_ai_batches')->where('id',$this->batchId)->whereIn('status',['queued','processing'])->update(['status'=>'failed','error_message'=>'Proses AI terhenti. Hasil yang sudah selesai dapat ditinjau; field lainnya dapat diisi manual atau diproses ulang.','updated_at'=>now()]);
  DB::table('st_ai_suggestions')->where('batch_id',$this->batchId)->where('status','processing')->update(['status'=>'failed','error_message'=>'Pemrosesan model terhenti.','updated_at'=>now()]);
 }
}
