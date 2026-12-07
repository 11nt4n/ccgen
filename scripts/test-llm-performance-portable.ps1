param([ValidateRange(1,5)][int]$Repeats=2,[string]$FailedFrom)
. (Join-Path $PSScriptRoot 'portable-env.ps1')
Set-Location -LiteralPath $projectRoot
$env:CCGEN_LLM_CASES='[]'
$env:CCGEN_LLM_BASELINE_REPORT=''
if($FailedFrom){
 $baselinePath=[IO.Path]::GetFullPath($FailedFrom)
 $reportRoot=Join-Path $runtime 'reports'
 if(!$baselinePath.StartsWith($reportRoot+'\',[StringComparison]::OrdinalIgnoreCase)){throw 'Baseline harus berada di .runtime\reports pada D.'}
 $baseline=Get-Content -LiteralPath $baselinePath -Raw | ConvertFrom-Json
 $failed=@($baseline.samples | Where-Object {!$_.passed} | ForEach-Object {$_.case})
 if(!$failed.Count){throw 'Laporan baseline tidak memiliki skenario gagal.'}
 foreach($case in $failed){if($case -match '^identity_repeat_([1-5])$'){$Repeats=[Math]::Max($Repeats,[int]$Matches[1])}}
 $env:CCGEN_LLM_CASES=ConvertTo-Json -InputObject $failed -Compress
 $env:CCGEN_LLM_BASELINE_REPORT=$baselinePath
 Write-Output ('Mengulang: '+($failed -join ', '))
}
$env:APP_ENV='testing'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:CACHE_STORE='array'
$env:SESSION_DRIVER='array'
$env:QUEUE_CONNECTION='sync'
$env:MAIL_MAILER='array'
$env:CCGEN_LLM_BENCHMARK='1'
$env:CCGEN_LLM_REPEATS=[string]$Repeats
$env:CCGEN_TEST_OLLAMA_URL='http://127.0.0.1:11435'
$stamp=[DateTime]::Now.ToString('yyyyMMdd-HHmmss')
$env:LARAVEL_STORAGE_PATH=Join-Path $runtime ('llm-benchmark-storage-'+$stamp)
foreach($suffix in @('app/private','framework/cache/data','framework/sessions','framework/views','logs')){New-Item -ItemType Directory -Force -Path (Join-Path $env:LARAVEL_STORAGE_PATH $suffix)|Out-Null}
$reports=Join-Path $runtime 'reports'
New-Item -ItemType Directory -Force -Path $reports|Out-Null
$env:CCGEN_LLM_REPORT_PREFIX=Join-Path $reports ('llm-performance-'+$stamp)
$models=Invoke-RestMethod 'http://127.0.0.1:11435/api/tags' -TimeoutSec 5
if(!($models.models|Where-Object {$_.name -eq 'qwen3.5:9b'})){throw 'Model qwen3.5:9b belum siap. Jalankan launcher portable terlebih dahulu.'}
$environment=@{
 timestamp=[DateTime]::Now.ToString('o')
 ollama_version=(Invoke-RestMethod 'http://127.0.0.1:11435/api/version' -TimeoutSec 4).version
 models=(Invoke-RestMethod 'http://127.0.0.1:11435/api/ps' -TimeoutSec 4).models
 cpu=(Get-CimInstance Win32_Processor | Select-Object Name,NumberOfCores,NumberOfLogicalProcessors)
 memory=(Get-CimInstance Win32_ComputerSystem | Select-Object TotalPhysicalMemory)
 note='Ollama size is reported model memory, not process peak RAM. Snapshot before benchmark; model may be unloaded.'
}
$environmentJson=$environment|ConvertTo-Json -Depth 7
[IO.File]::WriteAllText(($env:CCGEN_LLM_REPORT_PREFIX+'-environment.json'),$environmentJson,(New-Object System.Text.UTF8Encoding($false)))
[IO.File]::WriteAllText((Join-Path $reports 'llm-performance-environment.json'),$environmentJson,(New-Object System.Text.UTF8Encoding($false)))
& $phpExecutable -d max_execution_time=0 vendor/phpunit/phpunit/phpunit --filter LocalLlmPerformanceTest --testdox
$benchmarkExit=$LASTEXITCODE
if(Test-Path -LiteralPath ($env:CCGEN_LLM_REPORT_PREFIX+'.json')){& (Join-Path $PSScriptRoot 'render-llm-performance-report.ps1') -ReportPath ($env:CCGEN_LLM_REPORT_PREFIX+'.json')}
Write-Output ('Laporan: '+$env:CCGEN_LLM_REPORT_PREFIX+'.json')
exit $benchmarkExit
