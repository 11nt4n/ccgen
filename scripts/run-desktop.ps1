param([switch]$StartServer)
if (Test-Path -LiteralPath (Join-Path (Split-Path -Parent $PSScriptRoot) '.runtime/web/migration-complete.json')) {
    & (Join-Path $PSScriptRoot 'run-web.ps1') -OpenBrowser
    return
}
. (Join-Path $PSScriptRoot 'desktop-env.ps1')
if ($StartServer) {
    & (Join-Path $PSScriptRoot 'run-portable.ps1')
    if ($LASTEXITCODE -ne 0) { throw 'Local server failed to start.' }
}
$executable = Join-Path $projectRoot 'artifacts\desktop\CCGen-Desktop.exe'
if (!(Test-Path -LiteralPath $executable)) {
    throw 'Build the desktop app first: PowerShell -ExecutionPolicy Bypass -File .\scripts\build-desktop.ps1'
}
Start-Process -FilePath $executable -WorkingDirectory (Split-Path -Parent $executable)
Write-Output 'CCGen Desktop started. The login window opens directly; the local server must be running.'
