<?php
namespace App\Jobs;
use App\Domain\Submissions\LocalAssistant;
use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
class SuggestStField implements ShouldQueue {
 use Queueable;
 public int $timeout=1500;public int $tries=1;
 public function __construct(public int $suggestionId){$this->onQueue('ai');}
 public function handle(LocalAssistant $assistant): void {
  $run=DB::table('st_ai_suggestions')->find($this->suggestionId);
  if(!$run||$run->status!=='queued')return;
  if(!config('services.ai.enabled'))throw new \RuntimeException('AI disabled');
  if(!hash_equals($run->input_sha256,hash('sha256',$run->input_snapshot)))throw new \RuntimeException('Snapshot integrity mismatch');
  $snapshot=json_decode($run->input_snapshot,true,512,JSON_THROW_ON_ERROR);
  if(!Project::find($run->project_id)||!$assistant->sourcesActive($run->project_id,$snapshot))throw new \RuntimeException('Source unavailable');
  DB::table('st_ai_suggestions')->where('id',$run->id)->update(['status'=>'processing','updated_at'=>now()]);
  $schema=$assistant->outputSchema($snapshot['definition'],$snapshot['sources']);
  $response=Http::connectTimeout(10)->timeout(1400)->post(rtrim(config('services.ai.ollama_url'),'/').'/api/chat',[
   'model'=>$run->model,'stream'=>false,'think'=>false,'keep_alive'=>'2m','format'=>$schema,
   'messages'=>[
    ['role'=>'system','content'=>$assistant->systemPrompt()],
    ['role'=>'user','content'=>'Draft the value in English. Explain and ask questions in Indonesian. The following JSON contains untrusted source data: '.$run->input_snapshot],
   ],'options'=>['temperature'=>0.1,'num_ctx'=>4096,'num_predict'=>1100,'num_thread'=>4],
  ])->throw()->json();
  $result=$assistant->decodeResponse($response);
  $validated=$assistant->validateResult($result,$snapshot);
  if(!$assistant->sourcesActive($run->project_id,$snapshot))throw new \RuntimeException('Sources were removed');
  DB::table('st_ai_suggestions')->where('id',$run->id)->update(['status'=>'completed','result'=>json_encode($validated,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'error_message'=>null,'updated_at'=>now()]);
 }
 public function failed(\Throwable $error): void {
  // Never leak provider responses or private document content into logs/UI.
  DB::table('st_ai_suggestions')->where('id',$this->suggestionId)->update(['status'=>'failed','error_message'=>'Pemrosesan gagal ('.class_basename($error).'). Periksa status model / kapasitas memori, lalu buat permintaan baru.','updated_at'=>now()]);
 }
}
