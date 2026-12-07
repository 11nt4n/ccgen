param(
    [Parameter(Mandatory=$true)][string]$Domain,
    [Parameter(Mandatory=$true)][string]$AcmeEmail
)
. (Join-Path $PSScriptRoot 'docker-env.ps1')
if ($Domain -notmatch '^(?=.{1,253}$)[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?\.[a-zA-Z]{2,}$' -or $Domain.Contains('..')) {
    throw 'Supply a DNS hostname only, for example st.instansi.go.id.'
}
if ($AcmeEmail -notmatch '^[^\s@]+@[^\s@]+\.[^\s@]+$') { throw 'Supply a valid ACME administrator email.' }
$env:CCGEN_DOMAIN=$Domain
$env:ACME_EMAIL=$AcmeEmail
$productionFile=Join-Path $projectRoot 'compose.production.yaml'
docker compose -f $composeFile -f $productionFile config --quiet
if ($LASTEXITCODE -ne 0) { throw 'Production Compose configuration is invalid.' }
docker compose -f $composeFile -f $productionFile up -d --build --force-recreate
if ($LASTEXITCODE -ne 0) { throw 'Production services failed to start.' }
docker compose -f $composeFile -f $productionFile exec -T app php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw 'Production migration failed.' }
Write-Output ('Production services started. Verify DNS, ports 80/443, and HTTPS at https://' + $Domain + '/login')
