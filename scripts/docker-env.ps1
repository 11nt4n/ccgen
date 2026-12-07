$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot)).TrimEnd('\')
$expectedRoot = 'D:\1. Kuliah\0. PKL\ccgen'
if ($projectRoot -ine $expectedRoot) {
    throw "CCGen must run from $expectedRoot; current path: $projectRoot"
}
Set-Location -LiteralPath $projectRoot
$runtime = Join-Path $projectRoot '.runtime'
$temporary = Join-Path $runtime 'tmp'
$dockerConfig = Join-Path $projectRoot '.docker-client'
New-Item -ItemType Directory -Path $temporary, $dockerConfig -Force | Out-Null
$env:TEMP = $temporary
$env:TMP = $temporary
$env:DOCKER_CONFIG = $dockerConfig
$composeFile = Join-Path $projectRoot 'compose.yaml'