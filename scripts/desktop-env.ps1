$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot)).TrimEnd('\')
if ($projectRoot -ine 'D:\1. Kuliah\0. PKL\ccgen') { throw 'Use D:\1. Kuliah\0. PKL\ccgen for CCGen builds.' }
Set-Location -LiteralPath $projectRoot
$runtime = Join-Path $projectRoot '.runtime'
$env:TEMP = Join-Path $runtime 'tmp'
$env:TMP = $env:TEMP
$env:CARGO_HOME = Join-Path $runtime 'cargo'
$env:RUSTUP_HOME = Join-Path $runtime 'rustup'
$env:CARGO_TARGET_DIR = Join-Path $runtime 'desktop-target'
$env:RUSTUP_TOOLCHAIN = 'stable-x86_64-pc-windows-gnu'
$env:NPM_CONFIG_CACHE = Join-Path $runtime 'npm-cache'
$env:NPM_CONFIG_USERCONFIG = Join-Path $runtime 'npmrc'
$env:NPM_CONFIG_GLOBALCONFIG = Join-Path $runtime 'npmrc-global'
$env:LOCALAPPDATA = Join-Path $runtime 'local-app-data'
$env:APPDATA = Join-Path $runtime 'roaming-app-data'
$env:DOCKER_CONFIG = Join-Path $projectRoot '.docker-client'
$env:CCGEN_DATA_DIR = Join-Path $runtime 'desktop-data'
$env:PATH = (Join-Path $env:CARGO_HOME 'bin') + ';' + (Join-Path $runtime 'toolchain\mingw64\bin') + ';' + $env:PATH
foreach ($directory in @($env:TEMP, $env:CARGO_HOME, $env:RUSTUP_HOME, $env:NPM_CONFIG_CACHE, $env:LOCALAPPDATA, $env:APPDATA, $env:DOCKER_CONFIG)) {
    New-Item -ItemType Directory -Path $directory -Force | Out-Null
}
foreach ($file in @($env:NPM_CONFIG_USERCONFIG, $env:NPM_CONFIG_GLOBALCONFIG)) {
    if (!(Test-Path -LiteralPath $file)) { [IO.File]::WriteAllText($file, '') }
}
$nodeExecutable = 'D:\node.js\node.exe'
$npmCli = 'D:\node.js\node_modules\npm\bin\npm-cli.js'

$desktopRoot = Join-Path $projectRoot 'desktop'

$env:RC = Join-Path $runtime 'toolchain\compat\windres.exe'

$env:PATH=(Join-Path $runtime 'toolchain\compat')+';'+$env:PATH
