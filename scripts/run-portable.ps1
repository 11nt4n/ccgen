param([switch]$OpenDesktop,[switch]$RebuildAssets,[switch]$RequireAi)
if(Test-Path -LiteralPath (Join-Path (Split-Path -Parent $PSScriptRoot) '.runtime/web/migration-complete.json')) {
 & (Join-Path $PSScriptRoot 'run-web.ps1') -OpenBrowser:$OpenDesktop -RebuildAssets:$RebuildAssets -RequireAi:$RequireAi
 return
}
. (Join-Path $PSScriptRoot 'portable-env.ps1')
$lockPath=Join-Path $portableRoot 'startup.lock'
try{$startupLock=[IO.File]::Open($lockPath,[IO.FileMode]::OpenOrCreate,[IO.FileAccess]::ReadWrite,[IO.FileShare]::None)}
catch{throw 'Startup CCGen lain sedang berjalan. Tunggu proses tersebut selesai.'}
$created=@()
$pidPath=Join-Path $portableRoot 'processes.json'
$records=@()
function Save-PortableProcesses {
 [IO.File]::WriteAllText($pidPath,(ConvertTo-Json -InputObject @($records)),(New-Object System.Text.UTF8Encoding($false)))
}
try{
 foreach($required in @('artisan','vendor/autoload.php','.env')){
  if(!(Test-Path -LiteralPath (Join-Path $projectRoot $required))){throw "File aplikasi belum tersedia: $required"}
 }
 if(Test-Path -LiteralPath $pidPath){
  foreach($record in (Get-Content -LiteralPath $pidPath -Raw | ConvertFrom-Json)){
   $existing=Get-Process -Id $record.id -ErrorAction SilentlyContinue
   if($existing -and $existing.Path -ieq $phpExecutable -and $existing.StartTime.ToUniversalTime().Ticks -eq [long]$record.started){$records+=$record}
  }
 }
 if(!($records|Where-Object {$_.kind -eq 'server'}) -and (Get-NetTCPConnection -LocalPort 8088 -State Listen -ErrorAction SilentlyContinue)){throw 'Port 8088 dipakai proses lain. Hentikan proses tersebut atau server lama terlebih dahulu.'}
 if($RebuildAssets -or !(Test-Path (Join-Path $projectRoot 'public/build/manifest.json'))){
  if(!(Test-Path 'D:\node.js\node.exe')){throw 'Build aset membutuhkan Node di D:\node.js. Aset hasil build diperlukan untuk menjalankan aplikasi.'}
  & 'D:\node.js\node.exe' 'D:\node.js\node_modules\npm\bin\npm-cli.js' run build
  if($LASTEXITCODE -ne 0){throw 'Build frontend gagal.'}
 }
 try{
  & (Join-Path $PSScriptRoot 'start-ollama-portable.ps1')
  if($LASTEXITCODE -ne 0){throw 'Proses Ollama tidak siap.'}
  $models=Invoke-RestMethod 'http://127.0.0.1:11435/api/tags' -TimeoutSec 5
  if(!($models.models|Where-Object {$_.name -eq $env:OLLAMA_MODEL})){throw 'Model lokal belum tersedia.'}
 }catch{
  if($RequireAi){throw}
  Write-Warning ('AI lokal belum siap: '+$_.Exception.Message+' Pengisian manual tetap tersedia. Jalankan scripts\start-ollama-portable.ps1 untuk memulihkan AI.')
 }
 & $phpExecutable (Join-Path $PSScriptRoot 'check-portable-database.php') $env:DB_DATABASE (Join-Path $portableRoot 'backups')
 if($LASTEXITCODE -ne 0){throw 'Database portable tidak sehat; migrasi dibatalkan.'}
 & $phpExecutable (Join-Path $projectRoot 'artisan') migrate --seed --force --no-ansi
 if($LASTEXITCODE -ne 0){throw 'Migrasi portable gagal.'}
 foreach($kind in @('server','queue')){
  if($records|Where-Object {$_.kind -eq $kind}){continue}
  if($kind -eq 'server'){$arguments=@('-S','127.0.0.1:8088','-t','.','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')}
  else{$arguments=@('-d','max_execution_time=0','artisan','queue:work','database','--queue=ai,default','--sleep=1','--tries=1','--timeout=1500')}
  $working=if($kind -eq 'server'){Join-Path $projectRoot 'public'}else{$projectRoot}
  $child=Start-Process -FilePath $phpExecutable -ArgumentList $arguments -WorkingDirectory $working -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $portableRoot ($kind+'.stdout.log')) -RedirectStandardError (Join-Path $portableRoot ($kind+'.stderr.log'))
  $created+=$child
  $records+=@{kind=$kind;id=$child.Id;started=$child.StartTime.ToUniversalTime().Ticks}
  Save-PortableProcesses
 }
 $ready=$false
 for($i=0;$i -lt 20;$i++){
  foreach($child in $created){$child.Refresh();if($child.HasExited){throw 'Server/worker berhenti saat startup. Periksa .runtime\portable\*.stderr.log.'}}
  try{$response=Invoke-WebRequest -UseBasicParsing 'http://127.0.0.1:8088/login' -TimeoutSec 5;if($response.StatusCode -eq 200 -and $response.Content -match 'id="email"'){$ready=$true;break}}catch{}
  Start-Sleep -Seconds 1
 }
 if(!$ready){throw 'Server belum siap; periksa .runtime\portable\server.stderr.log.'}
 foreach($record in $records){$activeProcess=Get-Process -Id $record.id -ErrorAction SilentlyContinue;if(!$activeProcess -or $activeProcess.StartTime.ToUniversalTime().Ticks -ne [long]$record.started){throw 'Server/worker tidak aktif. Jalankan launcher kembali.'}}
 Write-Output 'CCGen portable siap: http://127.0.0.1:8088'
 Write-Output 'Database, model, cache, dan log aplikasi berada di D:\1. Kuliah\0. PKL\ccgen\.runtime.'
}catch{
 foreach($child in $created){$child.Refresh();if(!$child.HasExited){Stop-Process -Id $child.Id}}
 $createdIds=@($created|ForEach-Object {$_.Id})
 $records=@($records|Where-Object {$_.id -notin $createdIds})
 Save-PortableProcesses
 throw
}finally{$startupLock.Dispose()}
if($OpenDesktop){& (Join-Path $PSScriptRoot 'run-desktop.ps1')}
