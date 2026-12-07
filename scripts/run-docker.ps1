. (Join-Path $PSScriptRoot 'docker-env.ps1')
& (Join-Path $PSScriptRoot 'setup.ps1')
if ($LASTEXITCODE -and $LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
$aiEnabled=[IO.File]::ReadAllText((Join-Path $projectRoot '.env')) -match '(?m)^AI_ENABLED=true\s*$'
$profiles=@()
if($aiEnabled){$profiles=@('--profile','ai')}
docker compose -f $composeFile @profiles up -d --build --force-recreate
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
docker compose -f $composeFile exec -T app php artisan migrate --seed --force
exit $LASTEXITCODE