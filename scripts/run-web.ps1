param([switch]$OpenBrowser,[switch]$RebuildAssets,[switch]$RequireAi)
. (Join-Path $PSScriptRoot 'web-env.ps1')
$lockPath=Join-Path $webRoot 'startup.lock'
try{$lock=[IO.File]::Open($lockPath,[IO.FileMode]::OpenOrCreate,[IO.FileAccess]::ReadWrite,[IO.FileShare]::None)}catch{throw 'Startup web lain sedang berjalan.'}
$created=@();$records=@();$pidPath=Join-Path $webRoot 'processes.json'
function Save-WebProcesses {[IO.File]::WriteAllText($pidPath,(ConvertTo-Json -InputObject @($records)),(New-Object System.Text.UTF8Encoding($false)))}
try{
 if(Test-Path -LiteralPath $pidPath){
  foreach($record in (Get-Content -LiteralPath $pidPath -Raw|ConvertFrom-Json)){
   $process=Get-Process -Id $record.id -ErrorAction SilentlyContinue
   if($process -and $process.Path -ieq $phpExecutable -and $process.StartTime.ToUniversalTime().Ticks -eq [long]$record.started){$records+=$record}
  }
 }
 & (Join-Path $PSScriptRoot 'start-mysql-web.ps1')
 if($LASTEXITCODE -ne 0){throw 'MySQL web belum siap.'}
 if(!(Test-Path -LiteralPath (Join-Path $webRoot 'migration-complete.json'))){
  # Freeze the source before snapshot/import. Stop only recorded CCGen portable processes.
  & (Join-Path $PSScriptRoot 'stop-portable.ps1')
  & $phpExecutable (Join-Path $PSScriptRoot 'check-portable-database.php') (Join-Path $portableRoot 'database.sqlite') (Join-Path $portableRoot 'backups')
  if($LASTEXITCODE -ne 0){throw 'Integritas sumber gagal.'}
  & $phpExecutable artisan migrate --force --no-ansi
  if($LASTEXITCODE -ne 0){throw 'Pembuatan skema MySQL gagal.'}
  & $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') migrate
  if($LASTEXITCODE -ne 0){throw 'Migrasi SQLite ke MySQL gagal. Data SQLite asli dipertahankan.'}
  & $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') activate
  if($LASTEXITCODE -ne 0){throw 'Aktivasi environment web gagal.'}
 }else{
  & $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') backup
  if($LASTEXITCODE -ne 0){throw 'Backup MySQL gagal.'}
  & $phpExecutable artisan migrate --force --no-ansi
  if($LASTEXITCODE -ne 0){throw 'Migrasi skema web gagal.'}
 }
 if($RebuildAssets -or !(Test-Path -LiteralPath 'public/build/manifest.json')){
  . (Join-Path $PSScriptRoot 'desktop-env.ps1')
  & $nodeExecutable $npmCli run build
  if($LASTEXITCODE -ne 0){throw 'Build frontend gagal.'}
  . (Join-Path $PSScriptRoot 'web-env.ps1')
 }
 try{
  & (Join-Path $PSScriptRoot 'start-ollama-portable.ps1')
  if($LASTEXITCODE -ne 0){throw 'Ollama belum siap.'}
 }catch{if($RequireAi){throw};Write-Warning ('AI lokal: '+$_.Exception.Message+' Pengisian manual tersedia.')}
 if(!($records|Where-Object {$_.kind -eq 'server'}) -and (Get-NetTCPConnection -LocalPort 8088 -State Listen -ErrorAction SilentlyContinue)){throw 'Port 8088 digunakan proses lain; proses tersebut tidak dihentikan.'}
 foreach($kind in @('server','queue')){
  if($records|Where-Object {$_.kind -eq $kind}){continue}
  if($kind -eq 'server'){$arguments=@('-S','127.0.0.1:8088','-t','.','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php');$working=Join-Path $projectRoot 'public'}
  else{$arguments=@('-d','max_execution_time=0','artisan','queue:work','database','--queue=ai,default','--sleep=1','--tries=1','--timeout=1500');$working=$projectRoot}
  $child=Start-Process -FilePath $phpExecutable -ArgumentList $arguments -WorkingDirectory $working -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $webRoot ($kind+'.stdout.log')) -RedirectStandardError (Join-Path $webRoot ($kind+'.stderr.log'))
  $created+=$child;$records+=@{kind=$kind;id=$child.Id;started=$child.StartTime.ToUniversalTime().Ticks};Save-WebProcesses
 }
 $ready=$false
 for($attempt=0;$attempt -lt 20;$attempt++){
  foreach($child in $created){$child.Refresh();if($child.HasExited){throw 'Proses web berhenti saat startup.'}}
  try{$response=Invoke-WebRequest -UseBasicParsing 'http://127.0.0.1:8088/login' -TimeoutSec 5;if($response.StatusCode -eq 200 -and $response.Content -match 'id="email"'){$ready=$true;break}}catch{}
  Start-Sleep -Milliseconds 500
 }
 if(!$ready){throw 'Halaman login belum siap. Periksa .runtime/web/*.stderr.log.'}
 Write-Output 'CCGen WEB siap: http://127.0.0.1:8088/login'
 Write-Output 'Database aktif: MySQL. Data dan backup seluruhnya di D. Gunakan scripts/stop-web.ps1 untuk menghentikan.'
}catch{
 foreach($child in $created){$child.Refresh();if(!$child.HasExited){Stop-Process -Id $child.Id}}
 $createdIds=@($created|ForEach-Object {$_.Id});$records=@($records|Where-Object {$_.id -notin $createdIds});Save-WebProcesses
 throw
}finally{$lock.Dispose()}
if($OpenBrowser){& (Join-Path $PSScriptRoot 'open-web.ps1')}
