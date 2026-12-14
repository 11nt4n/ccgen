<?php
namespace App\Http\Controllers;
use App\Domain\Submissions\LocalAssistant;
use App\Domain\Submissions\SourceExtractor;
use App\Domain\Submissions\StructuredDraft;
use App\Jobs\SuggestStField;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StAssistantController extends Controller {
 public function index(Request $request,Project $project,StructuredDraft $draft,LocalAssistant $assistant){
  Gate::authorize('view',$project);if(!$request->boolean('history'))return redirect()->route('projects.workbench',[$project,'ai'=>'open']);$state=$draft->state($project);
  $documents=DB::table('st_ai_documents')->where('project_id',$project->id)->whereNull('deleted_at')->latest('id')->get();
  $runs=DB::table('st_ai_suggestions')->where('project_id',$project->id)->latest('id')->paginate(10);
  $health=$assistant->health();
  return view('projects.assistant',compact('project','state','documents','runs','health'));
 }
 public function upload(Request $request,Project $project,SourceExtractor $extractor){
  Gate::authorize('update',$project);abort_unless($project->st_form_version_id,422);
  $request->validate(['file'=>['required','file','max:20480','extensions:pdf,docx,txt,zip'],'kind'=>['required',Rule::in(['product','standard'])]]);
  abort_if(DB::table('st_ai_documents')->where('project_id',$project->id)->whereNull('deleted_at')->count()>=20,422,'Maksimal 20 dokumen aktif per pengajuan.');
  $file=$request->file('file');
  if(strtolower($file->getClientOriginalExtension())==='zip'&&$request->input('kind')!=='product')throw ValidationException::withMessages(['kind'=>'Source code harus menjadi bukti produk, bukan standar.']);
  $extracted=$extractor->extract($file);
  $disk=Storage::disk('private');$path=$disk->putFile('ai-sources/'.$project->id,$file);
  try{
   DB::transaction(function()use($request,$project,$file,$extracted,$path,$disk){
    $name=mb_substr(preg_replace('/[\x00-\x1f\x7f]/','',basename(str_replace('\\','/',$file->getClientOriginalName()))),0,240);
    $id=DB::table('st_ai_documents')->insertGetId(['project_id'=>$project->id,'uploaded_by'=>$request->user()->id,'name'=>$name,'path'=>$path,'kind'=>$request->input('kind'),'sha256'=>hash_file('sha256',$disk->path($path)),'size_bytes'=>$file->getSize(),'chunk_count'=>count($extracted['chunks']),'extraction_notice'=>$extracted['notice'],'source_type'=>$extracted['source_type']??'document','analysis_report'=>isset($extracted['report'])?json_encode($extracted['report'],JSON_THROW_ON_ERROR):null,'created_at'=>now(),'updated_at'=>now()]);
    foreach($extracted['chunks'] as $chunk)DB::table('st_ai_chunks')->insert(['document_id'=>$id]+$chunk);
    $this->audit($project,$request->user()->id,'st.ai.source.uploaded',$id);
   });
  }catch(\Throwable $e){$disk->delete($path);throw $e;}
  if($request->expectsJson())return response()->json(['status'=>'Sumber berhasil diindeks. Tinjau cakupan sebelum menjalankan bantuan AI.','analysis'=>$extracted['report']??null],201);
  return back()->with('status','Dokumen berhasil dibaca. Periksa kutipan, lalu pilih field untuk dibantu.');
 }
 public function source(Project $project,int $document){
  Gate::authorize('view',$project);
  $source=DB::table('st_ai_documents')->where('project_id',$project->id)->where('id',$document)->whereNull('deleted_at')->first()?:abort(404);
  $chunks=DB::table('st_ai_chunks')->where('document_id',$source->id)->orderBy('ordinal')->get();
  return view('projects.assistant-source',compact('project','source','chunks'));
 }
 public function download(Project $project,int $document){
  Gate::authorize('view',$project);
  $source=DB::table('st_ai_documents')->where('project_id',$project->id)->where('id',$document)->whereNull('deleted_at')->first()?:abort(404);
  $disk=Storage::disk('private');abort_unless($disk->exists($source->path),404);
  abort_unless(hash_equals($source->sha256,hash_file('sha256',$disk->path($source->path))),409,'Integritas sumber tidak cocok.');
  return $disk->download($source->path,$source->name,['X-Content-Type-Options'=>'nosniff']);
 }
 public function remove(Request $request,Project $project,int $document){
  Gate::authorize('update',$project);
  DB::transaction(function()use($request,$project,$document){
   $source=DB::table('st_ai_documents')->where('project_id',$project->id)->where('id',$document)->whereNull('deleted_at')->lockForUpdate()->first()?:abort(404);
   DB::table('st_ai_documents')->where('id',$source->id)->update(['deleted_at'=>now(),'updated_at'=>now()]);
   $this->audit($project,$request->user()->id,'st.ai.source.deactivated',$document);
  });
  return back()->with('status','Sumber dinonaktifkan dan tidak dipakai pada permintaan baru. Riwayat kutipan privat tetap disimpan untuk audit.');
 }
 public function request(Request $request,Project $project,LocalAssistant $assistant){
  Gate::authorize('update',$project);
  abort_unless(config('services.ai.enabled'),503,'AI belum diaktifkan.');
  $data=$request->validate(['section'=>['required','string','max:60'],'field'=>['required','string','max:100']]);
  $snapshot=$assistant->snapshot($project,$data['section'],$data['field']);
  $health=$assistant->health();if(!$health['ready'])throw ValidationException::withMessages(['ai'=>$health['message']]);
  $id=DB::transaction(function()use($project,$request,$snapshot,$data){
   DB::table('projects')->where('id',$project->id)->lockForUpdate()->first();
   abort_if(DB::table('st_ai_suggestions')->where('project_id',$project->id)->whereIn('status',['queued','processing'])->exists()||DB::table('st_ai_batches')->where('project_id',$project->id)->whereIn('status',['queued','processing'])->exists(),409,'Satu permintaan AI masih berjalan. Tunggu hasilnya sebelum membuat permintaan berikutnya.');
   $json=json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   $id=DB::table('st_ai_suggestions')->insertGetId(['project_id'=>$project->id,'requested_by'=>$request->user()->id,'st_form_version_id'=>$project->st_form_version_id,'section_key'=>$data['section'],'field_key'=>$data['field'],'base_revision'=>$snapshot['base_revision'],'model'=>config('services.ai.model'),'prompt_version'=>'st-grounded-field-v2','status'=>'queued','input_snapshot'=>$json,'input_sha256'=>hash('sha256',$json),'created_at'=>now(),'updated_at'=>now()]);
   $this->audit($project,$request->user()->id,'st.ai.requested',$id);return $id;
  });
  SuggestStField::dispatch($id);
  return redirect()->route('projects.assistant.index',$project)->with('status','Permintaan masuk antrean. Anda dapat mengerjakan bagian lain sambil menunggu.');
 }
 public function apply(Request $request,Project $project,int $suggestion,StructuredDraft $draft,LocalAssistant $assistant){
  Gate::authorize('update',$project);
  $request->validate(['confirm_review'=>['required','accepted'],'revision'=>['required','integer','min:0'],'allow_overwrite'=>['sometimes','accepted']]);
  DB::transaction(function()use($request,$project,$suggestion,$draft,$assistant){
   $locked=Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
   $run=DB::table('st_ai_suggestions')->where('project_id',$project->id)->where('id',$suggestion)->lockForUpdate()->first()?:abort(404);
   abort_unless($run->status==='completed'&&!$run->applied_at,409,'Usulan belum siap atau sudah diterapkan.');
   abort_unless((int)$locked->st_form_version_id===(int)$run->st_form_version_id,409,'Versi form / EAL berubah; buat usulan baru.');
   abort_unless(hash_equals($run->input_sha256,hash('sha256',$run->input_snapshot)),409,'Integritas snapshot tidak cocok.');
   $snapshot=json_decode($run->input_snapshot,true,512,JSON_THROW_ON_ERROR);
   abort_unless($assistant->sourcesActive($project->id,$snapshot),409,'Sumber telah dinonaktifkan; buat usulan baru.');
   $result=json_decode($run->result,true,512,JSON_THROW_ON_ERROR);abort_unless($result['applicable']??false,422,'Tidak ada usulan berbukti untuk diterapkan.');
   $state=$draft->state($locked);$section=$state['sections'][$run->section_key]??abort(409);
   abort_unless((int)$request->input('revision')===$section['revision']&&(int)$run->base_revision===$section['revision'],409,'Draf berubah setelah permintaan AI. Buat usulan baru agar isian terbaru tidak tertimpa.');
   $current=$section['values'][$run->field_key]??null;
   $empty=$current===null||$current===''||$current===[];
   abort_unless($empty||$request->boolean('allow_overwrite'),422,'Field sudah terisi. Konfirmasikan penggantian setelah membandingkan isinya.');
   $draft->save($locked,$run->section_key,[$run->field_key=>$result['value']],$section['revision'],$request->user()->id);
   DB::table('st_ai_suggestions')->where('id',$run->id)->update(['applied_at'=>now(),'updated_at'=>now()]);
   $this->audit($project,$request->user()->id,'st.ai.applied',$run->id);
  });
  return redirect()->route('projects.workbench',$project)->withFragment(DB::table('st_ai_suggestions')->where('id',$suggestion)->value('section_key'))->with('status','Usulan yang Anda tinjau telah diterapkan ke satu field. Periksa kembali kecukupan klaim dan sumbernya.');
 }
 private function audit(Project $project,int $actor,string $action,int $id): void {
  DB::table('audit_logs')->insert(['project_id'=>$project->id,'actor_id'=>$actor,'action'=>$action,'subject_type'=>'st_ai','subject_id'=>$id,'created_at'=>now()]);
 }
}
