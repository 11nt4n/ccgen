<?php
namespace App\Http\Controllers;
use App\Domain\Submissions\SourceSandbox;
use App\Jobs\ExecuteSourceCode;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Validation\Rule;
class SourceExecutionController extends Controller {
 public function start(Request $request,Project $project,SourceSandbox $sandbox){
  Gate::authorize('update',$project);
  $data=$request->validate(['document_id'=>['required','integer'],'runtime'=>['required',Rule::in(['python','node','php'])],'command'=>['required','array','min:1','max:20'],'command.*'=>['required','string','max:240'],'confirm'=>['accepted','required']]);
  abort_unless(in_array($data['command'][0],match($data['runtime']){'python'=>['python','python3'],'node'=>['node','npm'],'php'=>['php','composer']},true),422,'Perintah harus sesuai runtime.');
  $source=DB::table('st_ai_documents')->where('project_id',$project->id)->where('id',$data['document_id'])->where('source_type','source_code')->whereNull('deleted_at')->first()?:abort(404);
  $health=$sandbox->health();abort_unless($health['ready'],503,$health['message']);
  abort_unless(config('source_sandbox.images.'.$data['runtime']),503,'Image runtime belum disiapkan.');
  $id=DB::transaction(function()use($project,$request,$data,$source){
   Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
   abort_if(DB::table('st_source_runs')->where('project_id',$project->id)->whereIn('status',['queued','running'])->exists(),409,'Eksekusi masih berjalan.');
   $id=DB::table('st_source_runs')->insertGetId(['project_id'=>$project->id,'document_id'=>$source->id,'requested_by'=>$request->user()->id,'runtime'=>$data['runtime'],'command'=>json_encode($data['command']),'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);
   DB::table('audit_logs')->insert(['project_id'=>$project->id,'actor_id'=>$request->user()->id,'action'=>'st.source.execution.requested','subject_type'=>'source_run','subject_id'=>$id,'created_at'=>now()]);
   return $id;
  });
  ExecuteSourceCode::dispatch($id);return response()->json(['run_id'=>$id],202);
 }
}