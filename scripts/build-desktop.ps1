param([switch]$SkipSetup)
. (Join-Path $PSScriptRoot 'desktop-env.ps1')
if (!$SkipSetup) {
    & (Join-Path $PSScriptRoot 'setup-desktop.ps1')
    if ($LASTEXITCODE -ne 0) { throw 'Desktop setup failed.' }
}
Push-Location $desktopRoot
try {
    & $nodeExecutable $npmCli run tauri -- build --target x86_64-pc-windows-gnu --bundles nsis
    if ($LASTEXITCODE -ne 0) { throw 'Desktop build failed.' }
    $releaseRoot = Join-Path $env:CARGO_TARGET_DIR 'x86_64-pc-windows-gnu\release'
    $artifactRoot = Join-Path $projectRoot 'artifacts\desktop'
    New-Item -ItemType Directory -Path $artifactRoot -Force | Out-Null
    $installer = Get-ChildItem -LiteralPath (Join-Path $releaseRoot 'bundle\nsis') -Filter '*-setup.exe' |
        Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if (!$installer) { throw 'NSIS installer was not produced.' }
    Copy-Item -LiteralPath $installer.FullName -Destination (Join-Path $artifactRoot 'CCGen-Setup.exe') -Force
    Copy-Item -LiteralPath (Join-Path $releaseRoot 'ccgen-desktop.exe') -Destination (Join-Path $artifactRoot 'CCGen-Desktop.exe') -Force
    Get-ChildItem -LiteralPath $releaseRoot -Filter '*.dll' | ForEach-Object {
        Copy-Item -LiteralPath $_.FullName -Destination (Join-Path $artifactRoot $_.Name) -Force
    }
    $runtimeSource = Join-Path $releaseRoot 'webview2'
    $runtimeDestination = Join-Path $artifactRoot 'webview2'
    if (!(Test-Path -LiteralPath (Join-Path $runtimeSource 'msedgewebview2.exe'))) {
        throw 'Bundled WebView2 runtime was not produced.'
    }
    New-Item -ItemType Directory -Path $runtimeDestination -Force | Out-Null
    robocopy.exe $runtimeSource $runtimeDestination /E /NFL /NDL /NJH /NJS /NP | Out-Null
    if ($LASTEXITCODE -gt 7) { throw 'Portable WebView2 runtime copy failed.' }
    $global:LASTEXITCODE=0

    $hash = (Get-FileHash -LiteralPath (Join-Path $artifactRoot 'CCGen-Setup.exe') -Algorithm SHA256).Hash
    [IO.File]::WriteAllText((Join-Path $artifactRoot 'SHA256SUMS.txt'), $hash + '  CCGen-Setup.exe' + [Environment]::NewLine)
    Write-Output ('Installer ready: ' + (Join-Path $artifactRoot 'CCGen-Setup.exe'))
} finally { Pop-Location }
