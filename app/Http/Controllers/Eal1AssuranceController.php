<?php
namespace App\Http\Controllers;
use App\Domain\Submissions\Eal1Assurance;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Dompdf\Dompdf;
use Dompdf\Options;

class Eal1AssuranceController extends Controller {
 public function index(Request $request,Project $project,Eal1Assurance $service){
  Gate::authorize('view',$project);
  $state=$service->state($project);
  $selected=$request->query('component','ASE_INT.1');
  abort_unless(is_string($selected)&&isset($state['components'][$selected]),404);
  return view('projects.assurance',[
   'project'=>$project,'state'=>$state,'selected'=>$selected,'assuranceItem'=>$state['components'][$selected],
   'canReview'=>$service->canReview($project), 'canManageReviewers'=>$this->canManageReviewers($project),
   'files'=>DB::table('evidence_files')->where('project_id',$project->id)->orderByDesc('id')->get(),
   'history'=>DB::table('st_assurance_history')->where('project_id',$project->id)->where('component',$selected)->latest('revision')->limit(10)->get(),
  ]);
 }
 public function save(Request $request,Project $project,string $component,Eal1Assurance $service){
  Gate::authorize('view',$project);
  $data=$request->validate(['lane'=>'required|in:developer,review','revision'=>'required|integer|min:0','values'=>'present|array']);
  $service->save($project,$component,$data['lane'],$data['values'],(int)$data['revision']);
  if($request->expectsJson()){
   $item=$service->state($project)['components'][$component];
   return response()->json(['saved'=>true,'component'=>$component,'revision'=>(int)$data['revision']+1,'progress'=>['developer'=>$item['developer_progress'],'review'=>$item['review_progress']]]);
  }
  return redirect()->route('projects.assurance.index',[$project,'component'=>$component])->with('status','Bukti komponen disimpan.');
 }

 public function assignReviewer(Request $request,Project $project,Eal1Assurance $service){
  Gate::authorize('view',$project);
  $service->definition($project);
  abort_unless($this->canManageReviewers($project),403);
  $data=$request->validate(['email'=>'required|email|max:255']);
  $user=\App\Models\User::where('email',$data['email'])->first();
  if(!$user || (int)$user->id===(int)$project->created_by){
   throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'Gunakan akun terdaftar yang berbeda dari pembuat pengajuan.']);
  }
  $role=\App\Models\Role::where('name','reviewer')->firstOrFail();
  DB::transaction(function()use($project,$user,$role){
   DB::table('projects')->where('id',$project->id)->lockForUpdate()->first();
   $member=DB::table('project_members')->where('project_id',$project->id)->where('user_id',$user->id)->first();
   if($member){
    if((int)$member->role_id!==(int)$role->id)throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'Akun sudah memiliki peran lain dalam pengajuan. Peran tersebut tidak diubah.']);
    return;
   }
   $project->members()->attach($user->id,['role_id'=>$role->id]);
   DB::table('audit_logs')->insert(['project_id'=>$project->id,'actor_id'=>auth()->id(),'action'=>'st.assurance.reviewer.added','subject_type'=>'user','subject_id'=>$user->id,'created_at'=>now()]);
  });
  return back()->with('status','Reviewer ditambahkan ke pengajuan. Akun tersebut kini dapat membuka pengajuan ini.');
 }
 private function canManageReviewers(Project $project):bool {
  return Gate::allows('update',$project) && ((int)auth()->id()===(int)$project->created_by ||
   DB::table('project_members')->join('roles','roles.id','=','project_members.role_id')->where('project_id',$project->id)->where('user_id',auth()->id())->where('roles.name','admin')->exists());
 }

 public function preview(Project $project,Eal1Assurance $service){
  Gate::authorize('view',$project);
  $state=$service->state($project);
  $files=DB::table('evidence_files')->where('project_id',$project->id)->get()->keyBy('id');
  $pdf=new Dompdf(new Options(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false,'defaultFont'=>'DejaVu Sans','chroot'=>public_path(),'tempDir'=>storage_path('framework/cache')]));
  $pdf->setPaper('A4');
  $pdf->loadHtml(view('documents.assurance-pdf',compact('state','project','files'))->render(),'UTF-8');
  $pdf->render();
  return response($pdf->output())->header('Content-Type','application/pdf')->header('Content-Disposition','inline; filename="EAL1_Evaluation_Dossier_Draft.pdf"');
 }
}
