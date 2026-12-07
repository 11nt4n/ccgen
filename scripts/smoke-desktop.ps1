param([string]$Executable, [switch]$UseDefaultDataDirectory, [switch]$OfflineServer, [switch]$UiReview, [switch]$StructuredReview, [string]$ServerUrl='http://127.0.0.1:8088')
. (Join-Path $PSScriptRoot 'desktop-env.ps1')
if (!$Executable) { $Executable = Join-Path $projectRoot 'artifacts\desktop\CCGen-Desktop.exe' }
$Executable = [IO.Path]::GetFullPath($Executable)
if (!$Executable.StartsWith($projectRoot + '\', [StringComparison]::OrdinalIgnoreCase)) {
    throw 'Smoke test executable must be inside the approved project directory.'
}
if (!(Test-Path -LiteralPath $Executable)) { throw 'Build CCGen Desktop first.' }
$smokeData=Join-Path $runtime ('desktop-smoke-' + [DateTime]::Now.ToString('yyyyMMdd-HHmmss'))
if ($UseDefaultDataDirectory) {
    $smokeData=Join-Path (Split-Path -Parent $Executable) 'data'
    Remove-Item Env:CCGEN_DATA_DIR -ErrorAction SilentlyContinue
} else {
    $env:CCGEN_DATA_DIR=$smokeData
}
New-Item -ItemType Directory -Path $smokeData -Force | Out-Null
if ($OfflineServer) {
    if ($UseDefaultDataDirectory) { throw 'Offline test must use an isolated temporary profile.' }
    [IO.File]::WriteAllText((Join-Path $smokeData 'server.json'), '{"serverUrl":"http://127.0.0.1:1","downloadsPath":""}')
    $env:CCGEN_SMOKE_OFFLINE='1'
} else {
    Remove-Item Env:CCGEN_SMOKE_OFFLINE -ErrorAction SilentlyContinue
}
if ($ServerUrl -notmatch '^http://127\.0\.0\.1:\d+/?$') { throw 'Smoke server must be a local loopback URL.' }
if ($ServerUrl.TrimEnd('/') -ne 'http://127.0.0.1:8088') {
    if ($UseDefaultDataDirectory -or $OfflineServer -or $UiReview) { throw 'Use an isolated profile for a custom structured test server.' }
    [IO.File]::WriteAllText((Join-Path $smokeData 'server.json'), (@{serverUrl=$ServerUrl;downloadsPath=''}|ConvertTo-Json))
}
$env:CCGEN_SMOKE_SERVER_URL=$ServerUrl.TrimEnd('/')+'/'
$env:CCGEN_STRUCTURED_SMOKE=if ($StructuredReview) { '1' } else { '0' }
$env:CCGEN_UI_SMOKE=if ($UiReview) { '1' } else { '0' }
$env:CCGEN_SMOKE_DATA=$smokeData
$env:CCGEN_PROJECT_ROOT=$projectRoot
# CDP is enabled only in this isolated test process; normal launcher scripts do not enable it.
$env:WEBVIEW2_ADDITIONAL_BROWSER_ARGUMENTS='--remote-debugging-port=0 --remote-allow-origins=*'
if (!('CCGenWindowProbe' -as [type])) { Add-Type -Path (Join-Path $desktopRoot 'tests\window-probe.cs') }
$windowTitles=[Collections.Concurrent.ConcurrentQueue[string]]::new()
$monitorStop=[Threading.CancellationTokenSource]::new()
$processBox=[int[]]@(0)
$monitor=[PowerShell]::Create()
[void]$monitor.AddScript({ param($processBox,$titles,$stop)
    while (!$stop.IsCancellationRequested) {
        if ($processBox[0] -gt 0) {
            foreach ($title in [CCGenWindowProbe]::Titles([uint32]$processBox[0])) { $titles.Enqueue($title) }
        }
        [Threading.Thread]::Sleep(10)
    }
}).AddArgument($processBox).AddArgument($windowTitles).AddArgument($monitorStop.Token)
$monitorTask=$monitor.BeginInvoke()
$application=$null
try {
    $application=Start-Process -FilePath $Executable -WorkingDirectory (Split-Path -Parent $Executable) -PassThru
    $processBox[0]=$application.Id
    & $nodeExecutable (Join-Path $desktopRoot 'tests\smoke.mjs')
    if ($LASTEXITCODE -ne 0) { throw 'Desktop integration smoke test failed.' }
    $observed=@($windowTitles.ToArray() | Select-Object -Unique)
    if ($observed -notcontains 'CCGen - ST Workspace') { throw 'The login window never became visible.' }
    if (!$OfflineServer -and ($observed | Where-Object { $_ -like '*Koneksi server*' -or $_ -eq 'CCGen Desktop' })) {
        throw 'A launcher window appeared before or alongside login.'
    }
    if ($OfflineServer -and !($observed | Where-Object { $_ -like '*Koneksi server*' })) { throw 'Offline recovery window did not appear.' }
    if (![CCGenWindowProbe]::CloseWorkspace([uint32]$application.Id)) { throw 'Could not close the workspace window.' }
    if (!$application.WaitForExit(5000)) { throw 'Closing the workspace left the application running.' }
    $reportDirectory=Join-Path $runtime 'reports'
    $reportName=if ($OfflineServer) { 'desktop-windows-offline.json' } else { 'desktop-windows.json' }
    [IO.File]::WriteAllText((Join-Path $reportDirectory $reportName),(@{
        visibleWindows=$observed; launcherHiddenOnNormalStartup=(!$OfflineServer); closingWorkspaceExits=$true
    } | ConvertTo-Json))
    Write-Output ('Visible windows: ' + ($observed -join ', '))
    Write-Output 'Closing the login/workspace window exits the application: passed.'
} finally {
    $monitorStop.Cancel()
    $monitor.EndInvoke($monitorTask) | Out-Null
    $monitor.Dispose()
    $monitorStop.Dispose()
    if ($application -and !$application.HasExited) { Stop-Process -Id $application.Id -Force }
    Remove-Item Env:WEBVIEW2_ADDITIONAL_BROWSER_ARGUMENTS -ErrorAction SilentlyContinue
}