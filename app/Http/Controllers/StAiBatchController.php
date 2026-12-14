<?php
namespace App\Http\Controllers;
use App\Domain\Submissions\LocalAssistant;
use App\Domain\Submissions\StBatchAssistant;
use App\Domain\Submissions\StructuredDraft;
use App\Jobs\FillStBatch;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class StAiBatchController extends Controller {
 public function state(Request $request,Project $project,StBatchAssistant $assistant){
  Gate::authorize('view',$project);
  $data=$request->validate(['batch'=>['nullable','integer','min:1']]);
  return response()->json($assistant->state($project,isset($data['batch'])?(int)$data['batch']:null));
 }
 public function start(Request $request,Project $project,StructuredDraft $draft,StBatchAssistant $assistant,LocalAssistant $local){
  Gate::authorize('update',$project);abort_unless(config('services.ai.enabled'),503,'AI lokal belum aktif.');
  $state=$draft->state($project);
  $data=$request->validate(['scope'=>['required',Rule::in(array_merge(['starter','all'],array_keys($state['schema']['sections'])))]]);
  $health=$local->health();if(!$health['ready'])throw ValidationException::withMessages(['ai'=>$health['message']]);
  if(!DB::table('st_ai_documents')->where('project_id',$project->id)->where('kind','product')->whereNull('deleted_at')->exists())throw ValidationException::withMessages(['file'=>'Unggah ZIP source code atau dokumentasi produk terlebih dahulu.']);
  $targets=$assistant->targets($state,$data['scope']);
  if(!$targets)throw ValidationException::withMessages(['scope'=>'Tidak ada kolom kosong yang berlaku pada pilihan ini. Anda tetap bisa mengedit semua isian manual.']);
  $id=DB::transaction(function()use($project,$request,$targets){
   $locked=Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
   abort_unless((int)$locked->st_form_version_id===(int)$project->st_form_version_id,409,'Konfigurasi berubah; muat ulang editor.');
   abort_if(DB::table('st_ai_batches')->where('project_id',$project->id)->whereIn('status',['queued','processing'])->exists()||DB::table('st_ai_suggestions')->where('project_id',$project->id)->whereNull('batch_id')->whereIn('status',['queued','processing'])->exists(),409,'AI masih mengerjakan pengajuan ini.');
   $id=DB::table('st_ai_batches')->insertGetId(['project_id'=>$project->id,'requested_by'=>$request->user()->id,'st_form_version_id'=>$project->st_form_version_id,'targets'=>json_encode($targets),'cursor'=>0,'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);
   $this->audit($project,$request->user()->id,'st.ai.batch.requested',$id);return $id;
  });
  FillStBatch::dispatch($id);
  return response()->json(['batch_id'=>$id],202);
 }
 public function cancel(Request $request,Project $project,int $batch){
  Gate::authorize('update',$project);
  DB::transaction(function()use($project,$request,$batch){
   Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
   $record=DB::table('st_ai_batches')->where('project_id',$project->id)->where('id',$batch)->lockForUpdate()->first()?:abort(404);
   if(in_array($record->status,['queued','processing'],true))DB::table('st_ai_batches')->where('id',$batch)->update(['status'=>'cancelled','updated_at'=>now()]);
   $this->audit($project,$request->user()->id,'st.ai.batch.cancelled',$batch);
  });
  return response()->noContent();
 }
 public function apply(Request $request,Project $project,int $batch,StructuredDraft $draft,LocalAssistant $local){
  Gate::authorize('update',$project);
  $data=$request->validate(['confirm_review'=>['required','accepted'],'suggestions'=>['required','array','min:1','max:250'],'suggestions.*'=>['integer','distinct'],'revisions'=>['required','array'],'revisions.*'=>['integer','min:0']]);
  $state=DB::transaction(function()use($request,$project,$batch,$data,$draft,$local){
   $locked=Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
   $record=DB::table('st_ai_batches')->where('project_id',$project->id)->where('id',$batch)->lockForUpdate()->first()?:abort(404);
   abort_unless((int)$locked->st_form_version_id===(int)$record->st_form_version_id,409,'EAL berubah; buat usulan baru.');
   $runs=DB::table('st_ai_suggestions')->where('project_id',$project->id)->where('batch_id',$batch)->whereIn('id',$data['suggestions'])->lockForUpdate()->get();
   abort_unless($runs->count()===count($data['suggestions']),404);
   $state=$draft->state($locked);$values=[];
   foreach($runs as $run){
    abort_unless($run->status==='completed'&&!$run->applied_at,409,'Usulan belum selesai atau sudah diterapkan.');
    abort_unless(hash_equals($run->input_sha256,hash('sha256',$run->input_snapshot)),409,'Snapshot tidak valid.');
    $snapshot=json_decode($run->input_snapshot,true);$result=json_decode($run->result,true);
    abort_unless($result['applicable']??false,422,'Usulan tidak memiliki bukti yang cukup.');
    abort_unless($local->sourcesActive($project->id,$snapshot),409,'Sumber sudah dinonaktifkan.');
    $field=$state['schema']['sections'][$run->section_key]['fields'][$run->field_key]??abort(409);
    $current=$state['sections'][$run->section_key]['values'][$run->field_key]??null;
    abort_unless(StBatchAssistant::empty($current)&&hash_equals($snapshot['base_value_hash']??'',StBatchAssistant::fingerprint($current,$field)),409,'Kolom sudah Anda ubah. Isian manual dipertahankan; pilih usulan lain.');
    abort_unless(isset($data['revisions'][$run->section_key])&&(int)$data['revisions'][$run->section_key]===$state['sections'][$run->section_key]['revision'],409,'Revisi berubah. Simpan perubahan dan perbarui panel AI.');
    abort_unless($draft->applicable($field,$state['sections'][$run->section_key]['values']),409,'Kolom tidak lagi berlaku pada pilihan saat ini.');
    abort_if(isset($values[$run->section_key][$run->field_key]),422,'Usulan ganda untuk field yang sama.');
    $values[$run->section_key][$run->field_key]=$result['value'];
   }
   foreach($values as $section=>$fields)$draft->save($locked,$section,$fields,$state['sections'][$section]['revision'],$request->user()->id);
   DB::table('st_ai_suggestions')->whereIn('id',$data['suggestions'])->where('project_id',$project->id)->where('batch_id',$batch)->update(['applied_at'=>now(),'updated_at'=>now()]);
   $this->audit($project,$request->user()->id,'st.ai.batch.applied',$batch);
   return $draft->state($locked);
  });
  return response()->json(['state'=>$state]);
 }
 private function audit(Project $project,int $user,string $action,int $id): void {DB::table('audit_logs')->insert(['project_id'=>$project->id,'actor_id'=>$user,'action'=>$action,'subject_type'=>'st_ai_batch','subject_id'=>$id,'created_at'=>now()]);}
}
