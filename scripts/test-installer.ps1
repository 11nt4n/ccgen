. (Join-Path $PSScriptRoot 'desktop-env.ps1')
$installer = Join-Path $projectRoot 'artifacts\desktop\CCGen-Setup.exe'
if (!(Test-Path -LiteralPath $installer)) { throw 'Build the desktop installer first.' }
$expectedHash = (Get-Content -LiteralPath (Join-Path $projectRoot 'artifacts\desktop\SHA256SUMS.txt') -Raw).Split(' ')[0].Trim()
if ((Get-FileHash -LiteralPath $installer -Algorithm SHA256).Hash -ine $expectedHash) { throw 'Installer checksum mismatch.' }
$installRoot = [IO.Path]::GetFullPath((Join-Path $runtime 'installed-desktop'))
if (!$installRoot.StartsWith($projectRoot + '\', [StringComparison]::OrdinalIgnoreCase)) { throw 'Invalid installer test path.' }
# NSIS requires /D to be last; everything after /D= is the directory, including spaces.
$installation = Start-Process -FilePath $installer -ArgumentList ('/S /NS /D=' + $installRoot) -WindowStyle Hidden -Wait -PassThru
if ($installation.ExitCode -ne 0) { throw ('Installer failed with exit code ' + $installation.ExitCode) }
$executable = Join-Path $installRoot 'ccgen-desktop.exe'
foreach ($file in @($executable, (Join-Path $installRoot 'webview2\msedgewebview2.exe'), (Join-Path $installRoot 'uninstall.exe'))) {
    if (!(Test-Path -LiteralPath $file)) { throw ('Installed file missing: ' + $file) }
}
Write-Output ('Installer passed: ' + $installRoot)
& (Join-Path $PSScriptRoot 'smoke-desktop.ps1') -Executable $executable -UseDefaultDataDirectory
if ($LASTEXITCODE -ne 0) { throw 'Installed desktop smoke test failed.' }