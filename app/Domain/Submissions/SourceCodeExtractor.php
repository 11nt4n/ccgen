<?php
namespace App\Domain\Submissions;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Reads bounded ZIP members in memory. Never extracts or executes uploaded code. */
class SourceCodeExtractor {
 public function extract(UploadedFile $file): array {
  $zip=new \ZipArchive;
  if($zip->open($file->getRealPath())!==true)$this->invalid('ZIP source code tidak valid.');
  $chunks=[];$files=[];$skipped=[];$total=0;$indexedBytes=0;$seen=[];
  try{
   if($zip->numFiles>3000)$this->invalid('Maksimal 3.000 entri ZIP; keluarkan dependensi dan hasil build.');
   for($i=0;$i<$zip->numFiles;$i++){
    $stat=$zip->statIndex($i);if(!$stat)$this->invalid('Entri ZIP tidak dapat dibaca.');
    $path=str_replace('\\','/',$stat['name']);
    if(strlen($path)>200||preg_match('~(^/|:|[\x00-\x1f\x7f]|(^|/)\.\.?(/|$))~',$path))$this->invalid('Path ZIP tidak aman atau lebih dari 200 byte.');
    $normalized=mb_strtolower(rtrim($path,'/'));
    if(isset($seen[$normalized]))$this->invalid('Path duplikat / berbeda kapitalisasi tidak diizinkan.');
    $seen[$normalized]=true;
    foreach(explode('/',rtrim($path,'/')) as $segment)if(preg_match('~^(con|prn|aux|nul|com[1-9]|lpt[1-9])(\.|$)|[. ]$~i',$segment))$this->invalid('Nama file khusus Windows tidak diizinkan.');
    $opsys=0;$attrs=0;
    if($zip->getExternalAttributesIndex($i,$opsys,$attrs)&&(($attrs>>16)&0170000)===0120000)$this->invalid('Symlink tidak diizinkan dalam ZIP.');
    if(($stat['encryption_method']??0)!==0)$this->invalid('ZIP terenkripsi tidak didukung.');
    $total+=$stat['size'];
    if($stat['size']<0||$total>50000000||($stat['size']>1000000&&$stat['size']/max(1,$stat['comp_size'])>200))$this->invalid('Batas ukuran / rasio kompresi ZIP terlampaui.');
    if(str_ends_with($path,'/'))continue;
    $reason=$this->excluded($path);
    if(!$reason&&$stat['size']>262144)$reason='file melebihi 256 KiB';
    if($reason){$skipped[]=['path'=>$path,'reason'=>$reason];continue;}
    if(count($files)>=500||$indexedBytes+$stat['size']>2000000)$this->invalid('Maksimal 500 file atau 2 MB kode terbaca; unggah modul yang relevan.');
    $text=$zip->getFromIndex($i);
    if($text===false||strlen($text)!==$stat['size'])$this->invalid('Isi ZIP tidak lengkap.');
    if(str_contains($text,"\0")||!mb_check_encoding($text,'UTF-8')){$skipped[]=['path'=>$path,'reason'=>'biner / bukan UTF-8'];continue;}
    $indexedBytes+=strlen($text);
    $originalHash=hash('sha256',$text);$text=$this->redact($text,$redactions);$lines=preg_split('/\r\n|\n|\r/',$text);
    $files[]=['path'=>$path,'archive_entry'=>$stat['name'],'original_sha256'=>$originalHash,'sha256'=>hash('sha256',$text),'indexed_lines'=>count($lines),'redactions'=>$redactions];
    $buffer='';$start=1;$end=1;
    $emit=function()use(&$chunks,&$buffer,&$start,&$end,$path){
     if(trim($buffer)!=='')$chunks[]=['locator'=>$path.':L'.$start.'-L'.$end,'content'=>$buffer,'ordinal'=>count($chunks)+1];
     $buffer='';
    };
    foreach($lines as $n=>$line){
     // Bound fragments so retrieval never silently drops the cited part.
     for($offset=0;$offset<max(1,mb_strlen($line));$offset+=800){
      $part=mb_substr($line,$offset,800);
      if(mb_strlen($buffer)+mb_strlen($part)+1>950)$emit();
      if($buffer==='')$start=$n+1;$end=$n+1;$buffer.=$part."\n";
     }
    }
    $emit();
    if(count($chunks)>3000)$this->invalid('Maksimal 3.000 potongan kode; pecah proyek menjadi modul.');
   }
  }finally{$zip->close();}
  if(!$chunks)$this->invalid('Tidak ada source code UTF-8 yang dapat dianalisis dalam ZIP.');
  return ['chunks'=>$chunks,'notice'=>'Analisis statis source code; kode tidak dijalankan. '.count($files).' file diindeks, '.count($skipped).' dilewati. Rujukan memakai file/baris. Perilaku runtime dan kelengkapan ST tetap perlu verifikasi.',
   'source_type'=>'source_code','report'=>['mode'=>'static','executed'=>false,'indexed_files'=>$files,'skipped_files'=>$skipped,'indexed_bytes'=>$indexedBytes,'chunk_count'=>count($chunks),'limits'=>['files'=>500,'indexed_bytes'=>2000000,'archive_bytes'=>50000000]]];
 }
 private function excluded(string $path): ?string {
  $lower=strtolower($path);$base=basename($lower);
  if(preg_match('~(^|/)(vendor|node_modules|\.git|\.runtime|storage|dist|build|coverage|target|__pycache__|\.venv|venv)(/|$)~',$lower))return 'dependensi / data / hasil build';
  if(preg_match('~(^|/)schema(_sqlite)?\.sql$~',$lower))return null;
  if(preg_match('~^((.*\.)?env($|\.)|.*\.(pem|key|p12|pfx|keystore|sqlite|db|sql|log)$)~',$base)||in_array($base,['auth.json','credentials.json','secrets.json','secrets.php','smtp.json','id_rsa','id_ed25519'],true))return 'berkas rahasia / database';
  $ext=pathinfo($base,PATHINFO_EXTENSION);
  return in_array($ext,['php','js','jsx','ts','tsx','vue','py','java','kt','go','rs','c','h','cpp','cs','rb','sh','ps1','json','yaml','yml','toml','xml','md','txt','html','css','ini','conf'],true)||in_array($base,['dockerfile','makefile'],true)?null:'format di luar cakupan';
 }
 public function redact(string $text,?int &$count): string {
  $count=0;
  $text=preg_replace_callback('~-----BEGIN [^\r\n]*PRIVATE KEY-----.*?-----END [^\r\n]*PRIVATE KEY-----~s',function($m)use(&$count){$count++;return '[REDACTED PRIVATE KEY]'.str_repeat("\n",substr_count($m[0],"\n"));},$text);
  $text=preg_replace_callback('~((?:"|\x27)?(?:password|passwd|api[_-]?key|access[_-]?token|client[_-]?secret|app[_-]?key)(?:"|\x27)?\s*[:=]\s*)(["\x27])([^"\x27\r\n]+)\2~i',function($m)use(&$count){$count++;return $m[1].$m[2].'[REDACTED]'.$m[2];},$text);
  return $text;
 }
 private function invalid(string $message): never {throw ValidationException::withMessages(['file'=>$message]);}
}