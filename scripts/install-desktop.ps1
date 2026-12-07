. (Join-Path $PSScriptRoot 'docker-env.ps1')
$installer = Join-Path $projectRoot 'artifacts\desktop\CCGen-Setup.exe'
if (!(Test-Path -LiteralPath $installer)) { throw 'Build the desktop installer first.' }
$installationDirectory = Join-Path $projectRoot 'installed'
# The installer inherits TEMP/TMP on D from docker-env.ps1.
# NSIS requires /D to be last, without quoting the directory itself.
$installation = Start-Process -FilePath $installer -WorkingDirectory (Split-Path -Parent $installer) -ArgumentList ('/NS /D=' + $installationDirectory) -Wait -PassThru
if ($installation.ExitCode -ne 0) { throw ('Installer exited with code ' + $installation.ExitCode) }
Write-Output ('Installation location: ' + $installationDirectory)