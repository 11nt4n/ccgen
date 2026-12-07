. (Join-Path $PSScriptRoot 'docker-env.ps1')
docker compose -f $composeFile exec -T `
    -e APP_ENV=testing `
    -e CACHE_STORE=array `
    -e SESSION_DRIVER=array `
    -e DB_CONNECTION=sqlite `
    -e DB_DATABASE=:memory: `
    app php artisan test --compact
exit $LASTEXITCODE