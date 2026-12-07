param([switch]$LiveAi)
. (Join-Path $PSScriptRoot 'portable-env.ps1')
$env:APP_ENV='testing'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:CACHE_STORE='array'
$env:SESSION_DRIVER='array'
$env:QUEUE_CONNECTION='sync'
$env:MAIL_MAILER='array'
$env:LARAVEL_STORAGE_PATH=Join-Path $runtime ('test-storage-'+[DateTime]::Now.ToString('yyyyMMdd-HHmmss'))
foreach($suffix in @('app/private','framework/cache/data','framework/sessions','framework/views','logs')){New-Item -ItemType Directory -Force -Path (Join-Path $env:LARAVEL_STORAGE_PATH $suffix)|Out-Null}
$env:AI_ENABLED='false'
$env:CCGEN_LLM_BENCHMARK='0'
$env:CCGEN_LIVE_AI_TEST=if($LiveAi){'1'}else{'0'}
$env:CCGEN_TEST_OLLAMA_URL='http://127.0.0.1:11435'
if($LiveAi){& $phpExecutable -d max_execution_time=0 vendor/phpunit/phpunit/phpunit --filter LocalStAssistantLiveTest --testdox}
else{& $phpExecutable -d max_execution_time=0 vendor/phpunit/phpunit/phpunit --testdox}
exit $LASTEXITCODE
