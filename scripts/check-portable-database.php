<?php
// Standalone startup guard: do not bootstrap Laravel or read an application database.
$path=$argv[1]??'';$backupRoot=$argv[2]??'';
if($path===''||$backupRoot===''){fwrite(STDERR,"Database path required.\n");exit(1);}
try{
 $existed=is_file($path);
 if($existed&&filesize($path)===0)throw new RuntimeException('Database portable kosong / tidak valid. Simpan salinannya dan pulihkan dari backup sebelum startup.');
 $db=new PDO('sqlite:'.$path);$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$db->exec('PRAGMA busy_timeout=10000');
 if(!$existed)$db->exec('PRAGMA application_id=1128482629');
 if($db->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new RuntimeException('Integritas database portable gagal; startup dibatalkan.');
 if($existed){
  if(!is_dir($backupRoot))mkdir($backupRoot,0770,true);
  $backup=$backupRoot.'/database-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sqlite';
  $db->exec('VACUUM INTO '.$db->quote($backup));
  echo "Snapshot database portable tersimpan sebelum migrasi.\n";
 }
}catch(Throwable $error){fwrite(STDERR,$error->getMessage()."\n");exit(1);}
