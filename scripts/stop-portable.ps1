if(Test-Path -LiteralPath (Join-Path (Split-Path -Parent $PSScriptRoot) '.runtime/web/migration-complete.json')) {
 & (Join-Path $PSScriptRoot 'stop-web.ps1')
 return
}
. (Join-Path $PSScriptRoot 'docker-env.ps1')
$pidPath=Join-Path $runtime 'portable\processes.json'
$expectedBinary=Join-Path $runtime 'php83\php.exe'
if(!(Test-Path -LiteralPath $pidPath)){Write-Output 'Tidak ada proses portable tercatat.';return}
foreach($record in (Get-Content -LiteralPath $pidPath -Raw | ConvertFrom-Json)){
 $process=Get-Process -Id $record.id -ErrorAction SilentlyContinue
 if($process -and $process.Path -ieq $expectedBinary -and $process.StartTime.ToUniversalTime().Ticks -eq [long]$record.started){
  Stop-Process -Id $process.Id
  $null=$process.WaitForExit(5000)
 }
}
[IO.File]::WriteAllText($pidPath,'[]',(New-Object System.Text.UTF8Encoding($false)))
for($attempt=0;$attempt -lt 10;$attempt++){
 if(!(Get-NetTCPConnection -LocalPort 8088 -State Listen -ErrorAction SilentlyContinue)){break}
 Start-Sleep -Milliseconds 300
}
Write-Output 'Server dan worker portable dihentikan. Database tetap disimpan; Ollama tetap tersedia.'
