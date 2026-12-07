. (Join-Path $PSScriptRoot 'docker-env.ps1')
$ErrorActionPreference='Stop'
$qaRoot=Join-Path $runtime ('structured-qa-'+[DateTime]::Now.ToString('yyyyMMdd-HHmmss'))
New-Item -ItemType Directory -Path $qaRoot -Force | Out-Null
[IO.File]::WriteAllBytes((Join-Path $qaRoot 'database.sqlite'),[byte[]]@())
$qaName='ccgen-structured-qa-'+[DateTime]::Now.ToString('yyyyMMddHHmmss')
$started=$false
try {
    docker run -d --name $qaName --env-file (Join-Path $projectRoot '.env') -p '127.0.0.1:8089:80' --mount "type=bind,source=$qaRoot,target=/qa" -e APP_ENV=local -e DB_CONNECTION=sqlite -e DB_DATABASE=/qa/database.sqlite -e SESSION_DRIVER=file -e CACHE_STORE=array -e QUEUE_CONNECTION=sync -e LOG_CHANNEL=stderr ccgen-app:latest | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'QA container failed to start. Port 8089 must be available.' }
    $started=$true
    docker exec $qaName php artisan migrate --seed --force --no-ansi
    if ($LASTEXITCODE -ne 0) { throw 'QA database migration failed.' }
    & (Join-Path $PSScriptRoot 'smoke-desktop.ps1') -StructuredReview -ServerUrl 'http://127.0.0.1:8089'
    if ($LASTEXITCODE -ne 0) { throw 'Structured desktop smoke failed.' }
    Write-Output 'Structured QA used an isolated SQLite database; the work MySQL database was not changed.'
} finally {
    if ($started) { docker rm -f $qaName | Out-Null }
}