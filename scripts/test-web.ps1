param([switch]$LiveAi)
. (Join-Path $PSScriptRoot 'web-env.ps1')
& (Join-Path $PSScriptRoot 'start-mysql-web.ps1')
if($LASTEXITCODE -ne 0){throw 'MySQL web belum siap.'}
$stamp=[DateTime]::Now.ToString('yyyyMMddHHmmss')
& $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') create-qa ('ccgen_web_qa_'+$stamp)
if($LASTEXITCODE -ne 0){throw 'QA database gagal dibuat.'}
$qaRoot=Join-Path $webRoot ('qa-'+$stamp)
$env:DB_DATABASE='ccgen_web_qa_'+$stamp
$env:LARAVEL_STORAGE_PATH=Join-Path $qaRoot 'storage'
$env:APP_URL='http://127.0.0.1:8090'
$env:SESSION_COOKIE='ccgen_web_qa'
foreach($suffix in @('storage/app/private','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','browser-profile','browser-cache','downloads')){New-Item -ItemType Directory -Force -Path (Join-Path $qaRoot $suffix)|Out-Null}
if(Get-NetTCPConnection -LocalPort 8090 -State Listen -ErrorAction SilentlyContinue){throw 'QA port 8090 sedang digunakan.'}
& $phpExecutable artisan migrate --seed --force --no-ansi
if($LASTEXITCODE -ne 0){throw 'Migrasi QA MySQL gagal.'}
$server=$null;$worker=$null;$browserProcess=$null
try{
 $server=Start-Process -FilePath $phpExecutable -ArgumentList @('-S','127.0.0.1:8090','-t','.','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php') -WorkingDirectory (Join-Path $projectRoot 'public') -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $qaRoot 'server.log') -RedirectStandardError (Join-Path $qaRoot 'server.error.log')
 $worker=Start-Process -FilePath $phpExecutable -ArgumentList @('-d','max_execution_time=0','artisan','queue:work','database','--queue=ai,default','--sleep=1','--tries=1','--timeout=1500') -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $qaRoot 'worker.log') -RedirectStandardError (Join-Path $qaRoot 'worker.error.log')
 $browser=Join-Path $runtime 'browser\chrome-win64\chrome.exe'
 $profile=Join-Path $qaRoot 'browser-profile'
 $env:CCGEN_PROJECT_ROOT=$projectRoot
 $env:CCGEN_WEB_QA_PROFILE=$profile
 $env:CCGEN_WEB_LIVE_AI=if($LiveAi){'1'}else{'0'}
 $browserProcess=Start-Process -FilePath $browser -ArgumentList @('--headless=new','--disable-background-networking','--disable-component-update','--disable-sync','--disable-breakpad','--disable-crash-reporter','--no-first-run','--no-default-browser-check','--disable-gpu','--remote-debugging-port=0',('--user-data-dir="'+$profile+'"'),('--disk-cache-dir="'+(Join-Path $qaRoot 'browser-cache')+'"'),'about:blank') -WorkingDirectory $qaRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $qaRoot 'browser.log') -RedirectStandardError (Join-Path $qaRoot 'browser.error.log')
 & 'D:\node.js\node.exe' (Join-Path $PSScriptRoot 'test-web-browser.mjs')
 if($LASTEXITCODE -ne 0){throw 'Pengujian browser web gagal. Periksa .runtime/reports/web-browser-qa.json.'}
 Write-Output 'Web browser QA lulus menggunakan MySQL terpisah. Database kerja tidak diubah.'
}finally{
 foreach($process in @($server,$worker,$browserProcess)){if($process){$process.Refresh();if(!$process.HasExited){Stop-Process -Id $process.Id}}}
}
