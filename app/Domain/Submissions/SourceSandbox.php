<?php
namespace App\Domain\Submissions;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class SourceSandbox {
 public function health(): array {
  if(!config('source_sandbox.enabled'))return ['ready'=>false,'message'=>'Sandbox eksekusi belum dikonfigurasi pada worker terisolasi di D. Analisis kode tetap tersedia; source belum dijalankan.'];
  try{
   $binary=realpath(config('source_sandbox.docker',''));$data=realpath(config('source_sandbox.engine_data',''));
   if(!$binary||!is_file($binary)||!$data||!is_dir($data)||!preg_match('~^D:[/\\\\]~i',$binary)||!preg_match('~^D:[/\\\\]~i',$data))return ['ready'=>false,'message'=>'CLI dan lokasi data engine sandbox harus tersedia di D.'];
   $proof=base_path('.runtime/sandbox/engine-verification.json');
   if(!is_file($proof))return ['ready'=>false,'message'=>'Provisioning engine di D belum diverifikasi administrator.'];
   $verified=json_decode(file_get_contents($proof),true,512,JSON_THROW_ON_ERROR);
   $disk=realpath($verified['vm_disk']??'');
   if(!$disk||!is_file($disk)||!preg_match('~^D:[/\\\\]~i',$disk)||!str_starts_with(strtolower($disk),strtolower(rtrim($data,'/\\')).DIRECTORY_SEPARATOR)||empty($verified['engine_id'])||empty($verified['docker_root']))return ['ready'=>false,'message'=>'Catatan verifikasi disk VM dan engine D belum valid.'];
   $p=$this->process([$binary,'info','--format','{{json .}}']);$p->setTimeout(10);$p->mustRun();$info=json_decode($p->getOutput(),true,512,JSON_THROW_ON_ERROR);
   if(($info['OSType']??'')!=='linux'||!hash_equals((string)$verified['engine_id'],(string)($info['ID']??''))||$verified['docker_root']!==($info['DockerRootDir']??null))return ['ready'=>false,'message'=>'Engine aktif tidak cocok dengan catatan provisioning D. Eksekusi diblokir.'];
   return ['ready'=>true,'message'=>'Engine cocok dengan catatan administrator. Eksekusi memakai jaringan tertutup dan batas sumber daya.'];
  }catch(\Throwable){return ['ready'=>false,'message'=>'Engine sandbox belum dapat diverifikasi. Tidak ada source yang dijalankan.'];}
 }
 public function process(array $argv): Process {
  $temp=base_path('.runtime/tmp');$profile=base_path('.runtime/sandbox-profile');$config=base_path('.docker-client');
  foreach([$temp,$profile,$config] as $dir)if(!is_dir($dir))mkdir($dir,0700,true);
  // No .env / cloud credentials inherited by the CLI process.
  $env=[];foreach($_SERVER as $key=>$value)if(is_string($key))$env[$key]=false;
  foreach($_ENV as $key=>$value)$env[$key]=false;
  $env=array_replace($env,['TEMP'=>$temp,'TMP'=>$temp,'HOME'=>$profile,'USERPROFILE'=>$profile,'APPDATA'=>$profile,'LOCALAPPDATA'=>$profile,'DOCKER_CONFIG'=>$config,'SystemRoot'=>getenv('SystemRoot')?:'','PATH'=>dirname(config('source_sandbox.docker'))]);
  return new Process($argv,base_path(),$env);
 }
 public function execute(object $run): array {
  $health=$this->health();if(!$health['ready'])throw new \RuntimeException($health['message']);
  $image=config('source_sandbox.images.'.$run->runtime);
  if(!is_string($image)||!preg_match('/^(?:sha256:[a-f0-9]{64}|[a-zA-Z0-9][a-zA-Z0-9._\/:-]*@sha256:[a-f0-9]{64})$/',$image))throw new \RuntimeException('Image runtime terverifikasi belum dikonfigurasi. Image tidak diunduh otomatis.');
  $document=\Illuminate\Support\Facades\DB::table('st_ai_documents')->where('id',$run->document_id)->where('project_id',$run->project_id)->whereNull('deleted_at')->first();
  if(!$document||$document->source_type!=='source_code')throw new \RuntimeException('Source code tidak aktif.');
  $disk=Storage::disk('private');$archive=$disk->path($document->path);
  if(!hash_equals($document->sha256,hash_file('sha256',$archive)))throw new \RuntimeException('Integritas arsip source tidak cocok.');
  $report=json_decode($document->analysis_report,true,512,JSON_THROW_ON_ERROR);$root=$disk->path('source-runs/'.$run->id.'/input');
  if(is_dir($root))throw new \RuntimeException('Direktori run sudah ada; buat run baru.');
  mkdir($root,0700,true);$zip=new \ZipArchive;if($zip->open($archive)!==true)throw new \RuntimeException('ZIP tidak terbaca.');
  try{
   // Same bounded file set as analysis; execute original bytes, never extractTo().
   $extractor=app(SourceCodeExtractor::class);$uploaded=new \Illuminate\Http\UploadedFile($archive,'source.zip','application/zip',null,true);
   $check=$extractor->extract($uploaded);
   if($check['report']['indexed_files']!==$report['indexed_files'])throw new \RuntimeException('Indeks kode berubah.');
   foreach($report['indexed_files'] as $file){
    $raw=$zip->getFromName($file['archive_entry']);
    if($raw===false)throw new \RuntimeException('File tidak ditemukan.');
    $text=$raw;
    if(!hash_equals($file['original_sha256'],hash('sha256',$text)))throw new \RuntimeException('Hash kode berubah.');
    $target=$root.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$file['path']);if(!is_dir(dirname($target)))mkdir(dirname($target),0700,true);file_put_contents($target,$text);
   }
  }finally{$zip->close();}
  $name='ccgen-source-'.(int)$run->id;
  $argv=[config('source_sandbox.docker'),'run','--rm','--pull=never','--name',$name,'--network=none','--read-only','--cap-drop=ALL','--security-opt=no-new-privileges','--pids-limit=64','--memory=512m','--cpus=1','--user=65534:65534','--tmpfs','/tmp:rw,nosuid,nodev,size=128m','--mount','type=bind,source='.$root.',target=/input,readonly','--workdir=/tmp','--log-driver=none','--env=HOME=/tmp',$image,'/bin/sh','-c','mkdir /tmp/work && cp -R /input/. /tmp/work/ && cd /tmp/work && exec "$@"','ccgen'];
  $argv=array_merge($argv,json_decode($run->command,true,512,JSON_THROW_ON_ERROR));$process=$this->process($argv);$process->setTimeout(config('source_sandbox.timeout',120));$output='';
  try{
   $process->run(function($type,$buffer)use(&$output,$process){$output.=$buffer;if(strlen($output)>64000){$process->stop(0);throw new \RuntimeException('Batas log 64 KB terlampaui.');}});
   return ['exit_code'=>$process->getExitCode(),'output'=>$output,'image'=>$image,'command'=>json_decode($run->command,true),'mode'=>'sandbox','network'=>'none','scope'=>'Original bytes of indexed files only; excluded files were not executed.'];
  }finally{
   // Timeout/CLI exit must not leave the container alive.
   try{$cleanup=$this->process([config('source_sandbox.docker'),'rm','-f',$name]);$cleanup->setTimeout(10);$cleanup->run();}catch(\Throwable){}
  }
 }
}