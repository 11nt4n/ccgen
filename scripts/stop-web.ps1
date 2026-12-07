. (Join-Path $PSScriptRoot 'web-env.ps1')
$pidPath=Join-Path $webRoot 'processes.json'
if(Test-Path -LiteralPath $pidPath){
 foreach($record in (Get-Content -LiteralPath $pidPath -Raw|ConvertFrom-Json)){
  $process=Get-Process -Id $record.id -ErrorAction SilentlyContinue
  if($process -and $process.Path -ieq $phpExecutable -and $process.StartTime.ToUniversalTime().Ticks -eq [long]$record.started){Stop-Process -Id $process.Id;$null=$process.WaitForExit(5000)}
 }
 [IO.File]::WriteAllText($pidPath,'[]',(New-Object System.Text.UTF8Encoding($false)))
}
$recordPath=Join-Path $mysqlRoot 'process.json'
if(Test-Path -LiteralPath $recordPath){
 $record=Get-Content -LiteralPath $recordPath -Raw|ConvertFrom-Json
 $process=Get-Process -Id $record.id -ErrorAction SilentlyContinue
 if($process -and $process.Path -ieq $mysqlExecutable -and $process.StartTime.ToUniversalTime().Ticks -eq [long]$record.started){
  & $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') shutdown
  if($LASTEXITCODE -ne 0){throw 'MySQL belum dihentikan dengan aman.'}
  $null=$process.WaitForExit(10000)
 }
}
Write-Output 'Web server, worker dan MySQL CCGen dihentikan; data tetap tersimpan.'
