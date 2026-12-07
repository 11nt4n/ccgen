. (Join-Path $PSScriptRoot 'portable-env.ps1')
$webRoot=Join-Path $runtime 'web'
$mysqlRoot=Join-Path $runtime 'mysql'
$mysqlBase=Join-Path $mysqlRoot 'mysql-8.4.13.1-winx64'
$mysqlExecutable=Join-Path $mysqlBase 'bin\mysqld.exe'
foreach($suffix in @('storage/app/private','storage/app/public','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','backups','reports','browser-profile')){New-Item -ItemType Directory -Force -Path (Join-Path $webRoot $suffix)|Out-Null}
$credentialPath=Join-Path $webRoot 'mysql.credentials.json'
if(!(Test-Path -LiteralPath $credentialPath)){
 function New-WebSecret { $bytes=New-Object byte[] 32;$rng=[Security.Cryptography.RandomNumberGenerator]::Create();try{$rng.GetBytes($bytes)}finally{$rng.Dispose()};return [Convert]::ToBase64String($bytes) }
 $credentials=@{rootPassword=(New-WebSecret);password=(New-WebSecret);username='ccgen_web';database='ccgen_web';host='127.0.0.1';port=13307}
 [IO.File]::WriteAllText($credentialPath,($credentials|ConvertTo-Json),(New-Object System.Text.UTF8Encoding($false)))
}
$credentials=Get-Content -LiteralPath $credentialPath -Raw|ConvertFrom-Json
$env:DB_CONNECTION='mysql'
$env:DB_HOST=$credentials.host
$env:DB_PORT=[string]$credentials.port
$env:DB_DATABASE=$credentials.database
$env:DB_USERNAME=$credentials.username
$env:DB_PASSWORD=$credentials.password
$env:DB_URL=''
$env:DB_CHARSET='utf8mb4'
$env:DB_COLLATION='utf8mb4_unicode_ci'
$env:LARAVEL_STORAGE_PATH=Join-Path $webRoot 'storage'
$env:SESSION_COOKIE='ccgen_web_session'
$env:SESSION_SECURE_COOKIE='false'
$env:SESSION_HTTP_ONLY='true'
$env:SESSION_SAME_SITE='lax'
$env:APP_URL='http://127.0.0.1:8088'
$env:CCGEN_WEB_MODE='1'
$webKey=Join-Path $webRoot 'app.key'
if(!(Test-Path -LiteralPath $webKey)){Copy-Item -LiteralPath (Join-Path $portableRoot 'app.key') -Destination $webKey}
$env:APP_KEY=[IO.File]::ReadAllText($webKey).Trim()
