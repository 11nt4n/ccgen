<?php
namespace App\Jobs;
use App\Domain\Submissions\SourceSandbox;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{DB,Storage};
class ExecuteSourceCode implements ShouldQueue {
 use Queueable;
 public int $timeout=180;public int $tries=1;
 public function __construct(public int $runId){$this->onQueue('sandbox');}
 public function handle(SourceSandbox $sandbox): void {
  if(!DB::table('st_source_runs')->where('id',$this->runId)->where('status','queued')->update(['status'=>'running','updated_at'=>now()]))return;
  $run=DB::table('st_source_runs')->find($this->runId);
  try{
   $result=$sandbox->execute($run);
   $source=DB::table('st_ai_documents')->where('id',$run->document_id)->whereNull('deleted_at')->first();if(!$source)throw new \RuntimeException('Sumber telah dinonaktifkan.');
   $text="Sandbox run #{$run->id}\nSource archive document #{$run->document_id}\n".json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   $path='source-runs/'.$run->id.'/execution.txt';Storage::disk('private')->put($path,$text);
   DB::transaction(function()use($run,$result,$path,$text,$source){
    $id=DB::table('st_ai_documents')->insertGetId(['project_id'=>$run->project_id,'uploaded_by'=>$run->requested_by,'name'=>'Execution run '.$run->id.'.txt','path'=>$path,'kind'=>'product','source_type'=>'runtime','sha256'=>hash('sha256',$text),'size_bytes'=>strlen($text),'chunk_count'=>1,'extraction_notice'=>'Observed exit code and captured output only; not a certification or proof of every feature.','analysis_report'=>json_encode(['run_id'=>$run->id,'source_document_id'=>$run->document_id,'source_sha256'=>$source->sha256]),'created_at'=>now(),'updated_at'=>now()]);
    $ordinal=0;for($n=0;$n<mb_strlen($text);$n+=900){$ordinal++;DB::table('st_ai_chunks')->insert(['document_id'=>$id,'ordinal'=>$ordinal,'locator'=>'Sandbox run '.$run->id.' fragment '.$ordinal,'content'=>mb_substr($text,$n,900)]);}
    DB::table('st_ai_documents')->where('id',$id)->update(['chunk_count'=>$ordinal]);
    DB::table('st_source_runs')->where('id',$run->id)->update(['status'=>$result['exit_code']===0?'completed':'failed','exit_code'=>$result['exit_code'],'output'=>$result['output'],'evidence_document_id'=>$id,'updated_at'=>now()]);
   });
  }catch(\Throwable $e){DB::table('st_source_runs')->where('id',$run->id)->update(['status'=>'failed','error'=>mb_substr($e->getMessage(),0,1000),'updated_at'=>now()]);}
 }
 public function failed(\Throwable $e): void {DB::table('st_source_runs')->where('id',$this->runId)->whereIn('status',['queued','running'])->update(['status'=>'failed','error'=>'Worker berhenti; periksa dan bersihkan sandbox sebelum membuat run baru.','updated_at'=>now()]);}
}