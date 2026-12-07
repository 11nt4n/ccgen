param([switch]$DummyPrd)
. (Join-Path $PSScriptRoot 'portable-env.ps1')
$qaRoot=Join-Path $runtime ('ai-ui-qa-'+[DateTime]::Now.ToString('yyyyMMdd-HHmmss'))
$env:DB_DATABASE=Join-Path $qaRoot 'database.sqlite'
$env:LARAVEL_STORAGE_PATH=Join-Path $qaRoot 'storage'
$env:APP_URL='http://127.0.0.1:8089'
$env:SESSION_COOKIE='ccgen_ai_qa_session'
foreach($suffix in @('storage/app/private','storage/app/public','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs')){New-Item -ItemType Directory -Force -Path (Join-Path $qaRoot $suffix)|Out-Null}
[IO.File]::WriteAllBytes($env:DB_DATABASE,[byte[]]@())
& $phpExecutable artisan migrate --seed --force --no-ansi
if($LASTEXITCODE -ne 0){throw 'QA migration failed.'}
$server=$null;$worker=$null
try{
 if(Get-NetTCPConnection -LocalPort 8089 -State Listen -ErrorAction SilentlyContinue){throw 'QA port 8089 is busy.'}
 $server=Start-Process -FilePath $phpExecutable -ArgumentList @('-S','127.0.0.1:8089','-t','.','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php') -WorkingDirectory (Join-Path $projectRoot 'public') -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $qaRoot 'server.log') -RedirectStandardError (Join-Path $qaRoot 'server.error.log')
 $worker=Start-Process -FilePath $phpExecutable -ArgumentList @('-d','max_execution_time=0','artisan','queue:work','database','--queue=ai','--sleep=1','--tries=1','--timeout=1500') -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $qaRoot 'worker.log') -RedirectStandardError (Join-Path $qaRoot 'worker.error.log')
 $env:CCGEN_AI_SMOKE='1'
 $env:CCGEN_DUMMY_PRD_AI=if($DummyPrd){'1'}else{'0'}
 & (Join-Path $PSScriptRoot 'smoke-desktop.ps1') -ServerUrl 'http://127.0.0.1:8089'
 if($LASTEXITCODE -ne 0){throw 'AI desktop smoke failed.'}
 Write-Output 'AI desktop smoke used an isolated database. Work databases unchanged.'
}finally{
 Remove-Item Env:CCGEN_AI_SMOKE -ErrorAction SilentlyContinue
 Remove-Item Env:CCGEN_DUMMY_PRD_AI -ErrorAction SilentlyContinue
 foreach($process in @($server,$worker)){if($process -and !$process.HasExited){Stop-Process -Id $process.Id}}
}
