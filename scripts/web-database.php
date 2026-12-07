<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$mode=$argv[1]??'';
$quiet=in_array('--quiet',$argv,true);
try{
 if(strcasecmp(str_replace('/','\\',$root),'D:\\1. Kuliah\\0. PKL\\ccgen')!==0)throw new RuntimeException('Unapproved project directory.');
 $web=$root.'/.runtime/web';
 $credentials=json_decode(file_get_contents($web.'/mysql.credentials.json'),true,512,JSON_THROW_ON_ERROR);
 $db=new PDO("mysql:host=127.0.0.1;port=13307;dbname=ccgen_web;charset=utf8mb4",$credentials['username'],$credentials['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 if($mode==='health'){if(!$quiet)echo "MySQL web connection OK.\n";exit(0);}
 if($mode==='shutdown'){
  $admin=new PDO('mysql:host=127.0.0.1;port=13307;charset=utf8mb4','root',$credentials['rootPassword'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $admin->exec('SHUTDOWN');echo "MySQL web stopped gracefully.\n";exit(0);
 }
 if($mode==='create-qa'){
  $name=$argv[2]??'';
  if(!preg_match('/^ccgen_web_qa_[0-9]{14}$/',$name))throw new RuntimeException('Invalid QA database name.');
  $admin=new PDO('mysql:host=127.0.0.1;port=13307;charset=utf8mb4','root',$credentials['rootPassword'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $check=$admin->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');$check->execute([$name]);
  if((int)$check->fetchColumn()>0)throw new RuntimeException('QA database already exists.');
  $admin->exec('CREATE DATABASE '.chr(96).$name.chr(96).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $admin->exec('GRANT ALL PRIVILEGES ON '.chr(96).$name.chr(96).".* TO 'ccgen_web'@'127.0.0.1'");
  echo "Isolated MySQL QA database created.\n";exit(0);
 }

 if($mode==='activate'){
  if(!is_file($web.'/migration-complete.json'))throw new RuntimeException('Verified migration required before activation.');
  $envPath=$root.'/.env';$old=file_get_contents($envPath);
  $backup=$web.'/backups/env-before-web-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
  file_put_contents($backup,$old,LOCK_EX);
  $values=[
   'APP_ENV'=>'local','APP_DEBUG'=>'false','APP_URL'=>'http://127.0.0.1:8088',
   'APP_KEY'=>trim(file_get_contents($web.'/app.key')),
   'DB_CONNECTION'=>'mysql','DB_HOST'=>'127.0.0.1','DB_PORT'=>'13307','DB_DATABASE'=>'ccgen_web','DB_USERNAME'=>$credentials['username'],'DB_PASSWORD'=>$credentials['password'],'DB_URL'=>'',
   'LARAVEL_STORAGE_PATH'=>str_replace('\\','/',$web.'/storage'),
   'QUEUE_CONNECTION'=>'database','DB_QUEUE_RETRY_AFTER'=>'1800','CACHE_STORE'=>'file','SESSION_DRIVER'=>'file',
   'SESSION_COOKIE'=>'ccgen_web_session','SESSION_SECURE_COOKIE'=>'false','SESSION_HTTP_ONLY'=>'true','SESSION_SAME_SITE'=>'lax',
   'AI_ENABLED'=>'true','OLLAMA_URL'=>'http://127.0.0.1:11435','OLLAMA_MODEL'=>'qwen3.5:9b','CCGEN_WEB_MODE'=>'1',
  ];
  foreach($values as $key=>$value){
   $line=$key.'="'.str_replace(['\\','"'],['\\\\','\\"'],$value).'"';
   if(preg_match('/^'.preg_quote($key,'/').'=/m',$old))$old=preg_replace_callback('/^'.preg_quote($key,'/').'=[^\r\n]*/m',fn()=>$line,$old);
   else $old.="\n".$line;
  }
  file_put_contents($envPath,$old,LOCK_EX);
  echo "Default application environment switched to verified MySQL web runtime.\n";exit(0);
 }

 $source=$root.'/.runtime/portable/database.sqlite';
 $sqlite=new PDO('sqlite:'.$source,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $sqlite->exec('PRAGMA query_only=ON');
 if($sqlite->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new RuntimeException('Source SQLite integrity check failed.');
 $tables=$sqlite->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
 $quote=fn(string $s)=>chr(96).str_replace(chr(96),chr(96).chr(96),$s).chr(96);
 if($mode==='inspect'){
  $counts=[];foreach($tables as $table)$counts[$table]=(int)$sqlite->query('SELECT COUNT(*) FROM '.$quote($table))->fetchColumn();
  echo json_encode(['source'=>'portable SQLite','table_count'=>count($tables),'counts'=>$counts],JSON_PRETTY_PRINT)."\n";exit(0);
 }
 $marker=$web.'/migration-complete.json';
 $columnsFor=function(string $table)use($db,$quote){
  $columns=[];foreach($db->query('SHOW COLUMNS FROM '.$quote($table))->fetchAll(PDO::FETCH_ASSOC) as $column)$columns[$column['Field']]=$column['Type'];
  return $columns;
 };
 $sortJson=function(mixed $v)use(&$sortJson):mixed{
  if(is_object($v)){$a=get_object_vars($v);ksort($a);foreach($a as &$value)$value=$sortJson($value);return (object)$a;}
  if(is_array($v))return array_map($sortJson,$v);
  return $v;
 };
 $normalize=function(array $row,array $columns)use($sortJson):array{
  $out=[];
  foreach($columns as $column=>$type){
   $v=$row[$column]??null;
   if($v!==null){
    if(str_starts_with($type,'json'))$v=json_encode($sortJson(json_decode((string)$v,false,512,JSON_THROW_ON_ERROR)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    elseif(preg_match('/^(datetime|timestamp)/',$type))$v=(new DateTimeImmutable((string)$v))->format('Y-m-d H:i:s');
    else $v=(string)$v;
   }
   $out[$column]=$v;
  }
  return $out;
 };
 $digest=function(PDO $connection,string $table,array $columns)use($quote,$normalize):array{
  $hashes=[];foreach($connection->query('SELECT * FROM '.$quote($table))->fetchAll(PDO::FETCH_ASSOC) as $row)$hashes[]=hash('sha256',json_encode($normalize($row,$columns),JSON_THROW_ON_ERROR));
  sort($hashes,SORT_STRING);return ['count'=>count($hashes),'sha256'=>hash('sha256',implode("\n",$hashes))];
 };
 $stamp=date('Ymd-His');
 if($mode==='backup'){
  $path=$web.'/backups/mysql-'.$stamp.'-'.bin2hex(random_bytes(3)).'.sql';
  $fh=fopen($path,'xb');if(!$fh)throw new RuntimeException('Backup cannot be created.');
  fwrite($fh,"SET FOREIGN_KEY_CHECKS=0;\n");
  $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
  try{
   foreach($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){
    fwrite($fh,$db->query('SHOW CREATE TABLE '.$quote($table))->fetch(PDO::FETCH_NUM)[1].";\n");
    foreach($db->query('SELECT * FROM '.$quote($table))->fetchAll(PDO::FETCH_ASSOC) as $row){
     fwrite($fh,'INSERT INTO '.$quote($table).' ('.implode(',',array_map($quote,array_keys($row))).') VALUES ('.implode(',',array_map(fn($v)=>$v===null?'NULL':$db->quote((string)$v),array_values($row))).");\n");
    }
   }
   $db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  finally{fwrite($fh,"SET FOREIGN_KEY_CHECKS=1;\n");fclose($fh);}
  echo "MySQL backup created in .runtime/web/backups.\n";exit(0);
 }
 if($mode==='restore-check'){
  $backup=$argv[2]??'';
  $resolved=realpath($backup);
  $allowed=realpath($web.'/backups');
  if(!$resolved||!str_starts_with(strtolower($resolved),strtolower($allowed.DIRECTORY_SEPARATOR))||pathinfo($resolved,PATHINFO_EXTENSION)!=='sql')throw new RuntimeException('Backup must be a local SQL snapshot in the web backup directory.');
  $name='ccgen_web_restore_'.date('YmdHis');
  $admin=new PDO('mysql:host=127.0.0.1;port=13307;charset=utf8mb4','root',$credentials['rootPassword'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $check=$admin->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');$check->execute([$name]);
  if((int)$check->fetchColumn()>0)throw new RuntimeException('Restore QA database already exists.');
  $admin->exec('CREATE DATABASE '.$quote($name).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $admin->exec('USE '.$quote($name));
  $admin->exec(file_get_contents($resolved));
  $results=[];
  foreach($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){
   $columns=$columnsFor($table);
   $original=$digest($db,$table,$columns);$restored=$digest($admin,$table,$columns);
   if($original!==$restored)throw new RuntimeException('Restore differs from current database: '.$table);
   $results[$table]=$restored;
  }
  file_put_contents($web.'/reports/restore-check-'.date('Ymd-His').'.json',json_encode(['passed'=>true,'backup_sha256'=>hash_file('sha256',$resolved),'target'=>$name,'tables'=>$results],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
  echo 'Backup restore verified in isolated MySQL database: '.count($results)." tables.\n";exit(0);
 }

 if($mode!=='migrate')throw new RuntimeException('Unknown command.');
 if(is_file($marker)){echo "Migration already completed; existing MySQL data retained (no reimport).\n";exit(0);}
 foreach(['users','projects','audit_logs','st_section_drafts','st_assurance_drafts','evidence_files'] as $table){
  if((int)$db->query('SELECT COUNT(*) FROM '.$quote($table))->fetchColumn()>0)throw new RuntimeException('Target has existing user data; migration refused.');
 }
 if((int)$sqlite->query('SELECT COUNT(*) FROM jobs')->fetchColumn()>0)throw new RuntimeException('Source has pending jobs. Finish/cancel jobs before switching databases.');
 $sqlite->beginTransaction();
 $report=['started_at'=>date(DATE_ATOM),'source'=>'portable SQLite','target'=>'MySQL ccgen_web','tables'=>[],'files'=>[],'passed'=>false];
 $createdFiles=[];
 try{
  $appRoot=$root.'/.runtime/portable/storage/app';
  $targetRoot=$web.'/storage/app';
  if(is_dir($appRoot)){
   $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appRoot,FilesystemIterator::SKIP_DOTS));
   foreach($iterator as $file){
    if($file->isLink())throw new RuntimeException('Symbolic link in application storage; migration refused.');
    if(!$file->isFile())continue;
    $relative=substr($file->getPathname(),strlen($appRoot)+1);
    $target=$targetRoot.'/'.$relative;
    if(is_file($target)&&!hash_equals(hash_file('sha256',$file->getPathname()),hash_file('sha256',$target)))throw new RuntimeException('File conflict in target storage.');
    if(!is_dir(dirname($target)))mkdir(dirname($target),0770,true);
    if(!is_file($target)){if(!copy($file->getPathname(),$target))throw new RuntimeException('Application file copy failed.');$createdFiles[]=$target;}
    $hash=hash_file('sha256',$target);
    if(!hash_equals(hash_file('sha256',$file->getPathname()),$hash))throw new RuntimeException('Copied file hash differs.');
    $report['files'][]=['path'=>str_replace('\\','/',$relative),'sha256'=>$hash,'bytes'=>filesize($target)];
   }
  }
  $db->exec('SET FOREIGN_KEY_CHECKS=0');
  $db->beginTransaction();
  foreach($tables as $table){
   $columns=$columnsFor($table);
   $db->exec('DELETE FROM '.$quote($table));
   $names=array_keys($columns);
   $insert=$db->prepare('INSERT INTO '.$quote($table).' ('.implode(',',array_map($quote,$names)).') VALUES ('.implode(',',array_fill(0,count($names),'?')).')');
   foreach($sqlite->query('SELECT * FROM '.$quote($table))->fetchAll(PDO::FETCH_ASSOC) as $row)$insert->execute(array_values($normalize($row,$columns)));
   $original=$digest($sqlite,$table,$columns);$target=$digest($db,$table,$columns);
   if($original!==$target)throw new RuntimeException('Migration verification failed for table '.$table);
   $report['tables'][$table]=$target+['verified'=>true];
  }
  $foreignKeys=$db->query("SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
  foreach($foreignKeys as $fk){
   $orphans=$db->query('SELECT COUNT(*) FROM '.$quote($fk['TABLE_NAME']).' c LEFT JOIN '.$quote($fk['REFERENCED_TABLE_NAME']).' p ON c.'.$quote($fk['COLUMN_NAME']).'=p.'.$quote($fk['REFERENCED_COLUMN_NAME']).' WHERE c.'.$quote($fk['COLUMN_NAME']).' IS NOT NULL AND p.'.$quote($fk['REFERENCED_COLUMN_NAME']).' IS NULL')->fetchColumn();
   if((int)$orphans!==0)throw new RuntimeException('Foreign key integrity failed.');
  }
  $report['foreign_keys_verified']=count($foreignKeys);
  $db->commit();$sqlite->commit();
  $report['passed']=true;$report['completed_at']=date(DATE_ATOM);
  file_put_contents($marker,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),LOCK_EX);
  echo 'Migration verified: '.count($tables).' tables, '.count($report['files'])." application files. Original SQLite retained.\n";
 }catch(Throwable $e){
  if($db->inTransaction())$db->rollBack();
  if($sqlite->inTransaction())$sqlite->rollBack();
  $report['error']=$e->getMessage();$report['created_target_files']=count($createdFiles);
  throw $e;
 }finally{
  $db->exec('SET FOREIGN_KEY_CHECKS=1');
  file_put_contents($web.'/reports/migration-'.$stamp.'.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
 }
}catch(Throwable $error){
 if(!$quiet)fwrite(STDERR,$error->getMessage()."\n");
 exit(1);
}
