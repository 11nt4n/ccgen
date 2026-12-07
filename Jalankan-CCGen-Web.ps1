param([switch]$RebuildAssets,[switch]$RequireAi)
& (Join-Path $PSScriptRoot 'scripts/run-web.ps1') -OpenBrowser -RebuildAssets:$RebuildAssets -RequireAi:$RequireAi
