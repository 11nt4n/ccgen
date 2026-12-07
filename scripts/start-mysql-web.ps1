. (Join-Path $PSScriptRoot 'web-env.ps1')
if(!(Test-Path -LiteralPath $mysqlExecutable)){throw 'MySQL ZIP runtime belum tersedia di .runtime/mysql. Baca docs/WEB-LOKAL.md.'}
$data=Join-Path $mysqlRoot 'data'
foreach($suffix in @('data','tmp','logs')){New-Item -ItemType Directory -Force -Path (Join-Path $mysqlRoot $suffix)|Out-Null}
$configPath=Join-Path $mysqlRoot 'my.ini'
$baseForward=$mysqlBase.Replace('\','/')
$rootForward=$mysqlRoot.Replace('\','/')
$config=@"
[mysqld]
basedir="$baseForward"
datadir="$rootForward/data"
tmpdir="$rootForward/tmp"
port=13307
bind-address=127.0.0.1
mysqlx=0
local-infile=0
secure-file-priv=NULL
log-error="$rootForward/logs/mysql-error.log"
pid-file="$rootForward/mysql.pid"
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
innodb-buffer-pool-size=128M
max-connections=40
"@
[IO.File]::WriteAllText($configPath,$config,(New-Object System.Text.UTF8Encoding($false)))
$recordPath=Join-Path $mysqlRoot 'process.json'
$bootstrapPath=Join-Path $mysqlRoot 'bootstrap.sql'
if(Test-Path -LiteralPath $recordPath){
 $record=Get-Content -LiteralPath $recordPath -Raw|ConvertFrom-Json
 $existing=Get-Process -Id $record.id -ErrorAction SilentlyContinue
 if($existing -and $existing.Path -ieq $mysqlExecutable -and $existing.StartTime.ToUniversalTime().Ticks -eq [long]$record.started){
  & $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') health
  if($LASTEXITCODE -ne 0){throw 'MySQL tercatat aktif tetapi autentikasi/koneksi gagal.'}
  return
 }
}
if(Get-NetTCPConnection -LocalPort 13307 -State Listen -ErrorAction SilentlyContinue){throw 'Port 13307 dipakai proses yang tidak dikelola CCGen. Tidak dihentikan.'}
if(!(Test-Path -LiteralPath (Join-Path $data 'mysql'))){
 & $mysqlExecutable "--defaults-file=$configPath" --initialize-insecure
 if($LASTEXITCODE -ne 0){throw 'Inisialisasi MySQL gagal. Periksa .runtime/mysql/logs/mysql-error.log.'}
}
$arguments=@(('"'+"--defaults-file=$configPath"+'"'))
if(!(Test-Path -LiteralPath (Join-Path $mysqlRoot 'configured.json'))){
 $sql=@(
 "ALTER USER 'root'@'localhost' IDENTIFIED BY '$($credentials.rootPassword)';"
 "CREATE DATABASE IF NOT EXISTS ccgen_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
 "CREATE USER IF NOT EXISTS 'ccgen_web'@'127.0.0.1' IDENTIFIED BY '$($credentials.password)';"
 "GRANT ALL PRIVILEGES ON ccgen_web.* TO 'ccgen_web'@'127.0.0.1';"
 ) -join [Environment]::NewLine
 [IO.File]::WriteAllText($bootstrapPath,$sql,(New-Object System.Text.UTF8Encoding($false)))
 $arguments+=('"--init-file='+$bootstrapPath+'"')
}
$process=Start-Process -FilePath $mysqlExecutable -ArgumentList $arguments -WorkingDirectory $mysqlRoot -WindowStyle Hidden -PassThru
[IO.File]::WriteAllText($recordPath,(@{id=$process.Id;started=$process.StartTime.ToUniversalTime().Ticks}|ConvertTo-Json),(New-Object System.Text.UTF8Encoding($false)))
$ready=$false
for($attempt=0;$attempt -lt 40;$attempt++){
 $process.Refresh();if($process.HasExited){throw 'MySQL berhenti. Periksa log di .runtime/mysql/logs.'}
 & $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') health --quiet
 if($LASTEXITCODE -eq 0){$ready=$true;break}
 Start-Sleep -Milliseconds 500
}
if(!$ready){throw 'MySQL belum siap. Periksa log lokal.'}
[IO.File]::WriteAllText((Join-Path $mysqlRoot 'configured.json'),'{"configured":true}',(New-Object System.Text.UTF8Encoding($false)))
if(Test-Path -LiteralPath $bootstrapPath){Remove-Item -LiteralPath $bootstrapPath}
Write-Output 'MySQL web siap pada 127.0.0.1:13307; runtime/data/log di D.'
