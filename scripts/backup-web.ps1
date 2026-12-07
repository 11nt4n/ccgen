. (Join-Path $PSScriptRoot 'web-env.ps1')
& $phpExecutable (Join-Path $PSScriptRoot 'web-database.php') backup
if($LASTEXITCODE -ne 0){throw 'Backup database gagal.'}
$stamp=[DateTime]::Now.ToString('yyyyMMdd-HHmmss')
$destination=Join-Path $webRoot ('backups/full-'+$stamp)
New-Item -ItemType Directory -Force -Path $destination|Out-Null
$database=Get-ChildItem -LiteralPath (Join-Path $webRoot 'backups') -Filter 'mysql-*.sql'|Sort-Object LastWriteTime -Descending|Select-Object -First 1
Copy-Item -LiteralPath $database.FullName -Destination (Join-Path $destination 'database.sql')
Copy-Item -LiteralPath (Join-Path $webRoot 'app.key') -Destination (Join-Path $destination 'app.key')
Copy-Item -LiteralPath (Join-Path $projectRoot '.env') -Destination (Join-Path $destination 'application.env')
$filesRoot=Join-Path $webRoot 'storage/app'
Copy-Item -LiteralPath $filesRoot -Destination (Join-Path $destination 'app') -Recurse
$manifest=@()
foreach($file in (Get-ChildItem -LiteralPath $destination -File -Recurse)){
 $manifest+=@{path=$file.FullName.Substring($destination.Length+1);sha256=(Get-FileHash -LiteralPath $file.FullName -Algorithm SHA256).Hash;bytes=$file.Length}
}
[IO.File]::WriteAllText((Join-Path $destination 'manifest.json'),($manifest|ConvertTo-Json -Depth 4),(New-Object System.Text.UTF8Encoding($false)))
Write-Output ('Backup lengkap disimpan di '+$destination)
Write-Output 'Backup ini memuat data dan rahasia aplikasi; simpan secara privat.'
