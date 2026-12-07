. (Join-Path $PSScriptRoot 'docker-env.ps1')
$phpExecutable=Join-Path $runtime 'php83\php.exe'
if(!(Test-Path -LiteralPath $phpExecutable)){throw 'PHP portable diperlukan di .runtime\php83.'}
$portableRoot=Join-Path $runtime 'portable'
$env:LOCALAPPDATA=Join-Path $runtime 'portable-profile\local'
$env:APPDATA=Join-Path $runtime 'portable-profile\roaming'
foreach($folder in @($env:LOCALAPPDATA,$env:APPDATA)){New-Item -ItemType Directory -Force -Path $folder | Out-Null}
$env:APP_ENV='local'
$env:APP_DEBUG='false'
$env:APP_URL='http://127.0.0.1:8088'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=Join-Path $portableRoot 'database.sqlite'
$env:DB_QUEUE_RETRY_AFTER='1800'
$env:DB_JOURNAL_MODE='WAL'
$env:CACHE_STORE='file'
$env:SESSION_DRIVER='file'
$env:SESSION_COOKIE='ccgen_portable_session'
$env:QUEUE_CONNECTION='database'
$env:LOG_CHANNEL='single'
$env:AI_ENABLED='true'
$env:OLLAMA_URL='http://127.0.0.1:11435'
$env:OLLAMA_MODEL='qwen3.5:9b'
$env:LARAVEL_STORAGE_PATH=Join-Path $portableRoot 'storage'
$env:NPM_CONFIG_CACHE=Join-Path $runtime 'npm-cache'
$env:NPM_CONFIG_USERCONFIG=Join-Path $runtime 'npmrc'
$env:NPM_CONFIG_GLOBALCONFIG=Join-Path $runtime 'npmrc-global'
$env:COMPOSER_HOME=Join-Path $runtime 'composer-home'
$env:COMPOSER_CACHE_DIR=Join-Path $runtime 'composer-cache'
$poppler=Get-ChildItem (Join-Path $runtime 'poppler') -Filter pdftotext.exe -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty DirectoryName
if(!$poppler){throw 'Ekstraktor PDF portable diperlukan di .runtime\poppler.'}
$env:PATH=(Split-Path -Parent $phpExecutable)+';'+$poppler+';'+$env:PATH
foreach($suffix in @('storage/app/private','storage/app/public','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs')){
 New-Item -ItemType Directory -Force -Path (Join-Path $portableRoot $suffix) | Out-Null
}
# A distinct persistent application key for this local installation, never printed.
$keyPath=Join-Path $portableRoot 'app.key'
if(!(Test-Path -LiteralPath $keyPath)){
 $bytes=New-Object byte[] 32;$rng=[Security.Cryptography.RandomNumberGenerator]::Create()
 try{$rng.GetBytes($bytes)}finally{$rng.Dispose()}
 [IO.File]::WriteAllText($keyPath,'base64:'+ [Convert]::ToBase64String($bytes))
}
$env:APP_KEY=[IO.File]::ReadAllText($keyPath).Trim()
