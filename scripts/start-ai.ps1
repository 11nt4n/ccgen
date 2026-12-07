param([switch]$SkipBuild)
. (Join-Path $PSScriptRoot 'docker-env.ps1')
New-Item -ItemType Directory -Force -Path (Join-Path $runtime 'ollama'),(Join-Path $runtime 'ai-sources') | Out-Null
if (!(Test-Path -LiteralPath (Join-Path $projectRoot '.env'))) { & (Join-Path $PSScriptRoot 'setup.ps1') }
$envPath=Join-Path $projectRoot '.env'
$content=[IO.File]::ReadAllText($envPath)
foreach($setting in @(@('AI_ENABLED','true'),@('OLLAMA_MODEL','qwen3.5:9b'),@('OLLAMA_URL','http://ollama:11434'),@('REDIS_QUEUE_RETRY_AFTER','1800'))){
 $pattern='(?m)^'+$setting[0]+'=.*$'
 if($content -match $pattern){$content=[regex]::Replace($content,$pattern,$setting[0]+'='+$setting[1])}else{$content+=[Environment]::NewLine+$setting[0]+'='+$setting[1]+[Environment]::NewLine}
}
[IO.File]::WriteAllText($envPath,$content,(New-Object System.Text.UTF8Encoding($false)))
if(!$SkipBuild){
 docker compose -f $composeFile build app worker
 if($LASTEXITCODE -ne 0){throw 'Build gagal.'}
}
docker compose -f $composeFile --profile ai up -d mysql redis ollama app worker
if($LASTEXITCODE -ne 0){throw 'Server gagal dimulai.'}
docker compose -f $composeFile exec -T app php artisan migrate --force
if($LASTEXITCODE -ne 0){throw 'Migrasi gagal.'}
docker compose -f $composeFile exec -T ollama ollama pull qwen3.5:9b
if($LASTEXITCODE -ne 0){throw 'Unduhan model gagal. Jalankan ulang; unduhan dapat dilanjutkan.'}
docker compose -f $composeFile --profile ai up -d --force-recreate ai-worker
if($LASTEXITCODE -ne 0){throw 'Worker AI gagal dimulai.'}
docker compose -f $composeFile exec -T ollama ollama list
Write-Host 'AI lokal siap. Buka Pengajuan ST > Detail > Editor ST > Bantu isi dari dokumen.'
