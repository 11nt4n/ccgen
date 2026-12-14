<?php
namespace App\Domain\Submissions;

use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Process;
use Illuminate\Validation\ValidationException;

class SourceExtractor {
 public function extract(UploadedFile $file): array {
  $extension=strtolower($file->getClientOriginalExtension());
  if($extension==='zip')return app(SourceCodeExtractor::class)->extract($file);
  $path=$file->getRealPath();$notice=null;$units=[];
  if($extension==='pdf'){
   $p=new Process(['pdftotext','-enc','UTF-8','-f','1','-l','200','-layout',$path,'-']);$p->setTimeout(45);$outputBytes=0;$p->run(function($type,$buffer)use(&$outputBytes){$outputBytes+=strlen($buffer);if($outputBytes>2000000)$this->invalid('Teks PDF terlalu besar; pecah dokumen terlebih dahulu.');});
   if(!$p->isSuccessful()) $this->invalid('PDF tidak dapat dibaca. Gunakan PDF tanpa password atau DOCX/TXT.');
   foreach(explode("\f",$p->getOutput()) as $page=>$text) $units[]=['locator'=>'Halaman '.($page+1),'text'=>$text];
   $notice='Ekstraksi maksimum 200 halaman; gambar / hasil scan tidak di-OCR. Periksa kutipan hasil ekstraksi.';
  } elseif($extension==='docx'){
   $zip=new \ZipArchive;
   if($zip->open($path)!==true) $this->invalid('Berkas DOCX tidak valid.');
   try {
    $stat=$zip->statName('word/document.xml');
    if(!$stat||$stat['size']>10000000) $this->invalid('Isi DOCX terlalu besar atau tidak valid.');
    $xml=$zip->getFromName('word/document.xml');
    if(stripos($xml,'<!DOCTYPE')!==false||stripos($xml,'<!ENTITY')!==false) $this->invalid('Deklarasi XML tidak diizinkan.');
    $dom=new \DOMDocument;$previous=libxml_use_internal_errors(true);
    try {if(!$dom->loadXML($xml,LIBXML_NONET)) $this->invalid('XML DOCX tidak valid.');} finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
    $xpath=new \DOMXPath($dom);$xpath->registerNamespace('w','http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    foreach($xpath->query('//w:body//w:p') as $i=>$paragraph){
     $text='';foreach($xpath->query('.//w:t | .//w:tab | .//w:br',$paragraph) as $node) $text.=$node->localName==='t'?$node->textContent:' ';
     $units[]=['locator'=>'Paragraf '.($i+1),'text'=>$text];
    }
   } finally {$zip->close();}
   $notice='DOCX dirujuk berdasarkan nomor paragraf, bukan nomor halaman. Header, footer, gambar dan objek tertanam tidak diekstrak.';
  } elseif($extension==='txt'){
   $text=file_get_contents($path);
   if(!mb_check_encoding($text,'UTF-8')) $this->invalid('Simpan TXT sebagai UTF-8.');
   foreach(preg_split('/\R\s*\R/u',$text) as $i=>$paragraph) $units[]=['locator'=>'Paragraf '.($i+1),'text'=>$paragraph];
  } else $this->invalid('Gunakan PDF, DOCX atau TXT.');
  $chunks=[];$length=0;
  foreach($units as $unit){
   $text=trim(preg_replace('/\s+/u',' ',str_replace("\0",'',$unit['text']))??'');
   if($text==='')continue;$length+=mb_strlen($text);
   if($length>400000) $this->invalid('Teks melebihi 400.000 karakter; pecah dokumen menjadi beberapa bagian.');
   for($offset=0;$offset<mb_strlen($text);$offset+=1200){
    $part=mb_substr($text,$offset,1400);
    if(trim($part)!=='')$chunks[]=['locator'=>$unit['locator'].($offset?' · fragmen '.(int)($offset/1200+1):''),'content'=>$part,'ordinal'=>count($chunks)+1];
    if(count($chunks)>500) $this->invalid('Terlalu banyak kutipan; pecah dokumen menjadi bagian yang lebih kecil.');
   }
  }
  if(!$chunks)$this->invalid('Tidak ada teks terbaca. PDF hasil scan memerlukan OCR terlebih dahulu.');
  return ['chunks'=>$chunks,'notice'=>$notice];
 }
 private function invalid(string $message): never {throw ValidationException::withMessages(['file'=>$message]);}
}
