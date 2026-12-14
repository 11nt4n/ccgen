. (Join-Path $PSScriptRoot 'web-env.ps1')
& $phpExecutable artisan queue:work database --queue=sandbox --sleep=1 --tries=1 --timeout=180
exit $LASTEXITCODE