# Validasi operator untuk repository Secure Vault yang ditunjuk pengguna.
# Bukan endpoint eksekusi ZIP dan bukan bukti sandbox container telah tersedia.
. (Join-Path $PSScriptRoot 'portable-env.ps1')
$source='D:\1. Kuliah\0. PKL\secure vault'
$stamp=[DateTime]::Now.ToString('yyyyMMdd-HHmmss')
$qaRoot=Join-Path $runtime ('secure-vault-source-'+$stamp)
$copy=Join-Path $qaRoot 'source'
$logs=Join-Path $qaRoot 'logs'
New-Item -ItemType Directory -Force -Path $copy,$logs | Out-Null
$manifest=@()
foreach($folder in @('backend_php','frontend','docker')){
 foreach($file in (Get-ChildItem -LiteralPath (Join-Path $source $folder) -Recurse -File)){
  $relative=$file.FullName.Substring($source.Length+1)
  if($relative -match '[\\/](node_modules|vendor|dist|var|\.git)[\\/]' -or $file.Name -match '(?i)(^|\.)(env|pem|key|p12|pfx|sqlite|db|log)($|\.)' -or $file.Name -in @('secrets.php','smtp.json','auth.json','credentials.json')){continue}
  $target=Join-Path $copy $relative;New-Item -ItemType Directory -Force -Path (Split-Path -Parent $target)|Out-Null
  [IO.File]::Copy($file.FullName,$target,$false)
  $manifest+=@{path=$relative;sha256=(Get-FileHash -LiteralPath $target -Algorithm SHA256).Hash.ToLowerInvariant()}
 }
}
foreach($name in @('README.md','compose.yaml')){
 $target=Join-Path $copy $name;[IO.File]::Copy((Join-Path $source $name),$target,$false)
 $manifest+=@{path=$name;sha256=(Get-FileHash -LiteralPath $target -Algorithm SHA256).Hash.ToLowerInvariant()}
}
[IO.File]::WriteAllText((Join-Path $qaRoot 'source-manifest.json'),($manifest|ConvertTo-Json -Depth 5),(New-Object Text.UTF8Encoding($false)))
$env:PATH=(Split-Path -Parent $phpExecutable)+';D:\node.js;'+$env:PATH
$env:SECURE_VAULT_DATA_DIR=Join-Path $qaRoot 'data'
$env:SECURE_VAULT_STORAGE_DIR=Join-Path $qaRoot 'storage'
$env:APPDATA=Join-Path $qaRoot 'profile'
$env:LOCALAPPDATA=$env:APPDATA
$env:HOME=$env:APPDATA
New-Item -ItemType Directory -Force -Path $env:APPDATA,$env:SECURE_VAULT_DATA_DIR,$env:SECURE_VAULT_STORAGE_DIR|Out-Null
$cases=@()
function Invoke-SourceCase([string]$Name,[string]$Binary,[string[]]$Arguments){
 $stdout=Join-Path $logs ($Name+'.stdout.log');$stderr=Join-Path $logs ($Name+'.stderr.log')
 $watch=[Diagnostics.Stopwatch]::StartNew()
 $info=New-Object Diagnostics.ProcessStartInfo
 $info.FileName=$Binary;$info.Arguments=$Arguments -join ' ';$info.WorkingDirectory=$copy
 $info.UseShellExecute=$false;$info.CreateNoWindow=$true;$info.RedirectStandardOutput=$true;$info.RedirectStandardError=$true
 $child=[Diagnostics.Process]::Start($info)
 $outTask=$child.StandardOutput.ReadToEndAsync();$errTask=$child.StandardError.ReadToEndAsync()
 $timeout=-not $child.WaitForExit(120000)
 if($timeout){$child.Kill();$child.WaitForExit()}
 $exitCode=$child.ExitCode
 [IO.File]::WriteAllText($stdout,$outTask.GetAwaiter().GetResult(),(New-Object Text.UTF8Encoding($false)))
 [IO.File]::WriteAllText($stderr,$errTask.GetAwaiter().GetResult(),(New-Object Text.UTF8Encoding($false)))
 $script:cases+=@{name=$Name;exit_code=$exitCode;timeout=$timeout;passed=(!$timeout -and $exitCode -eq 0);elapsed_seconds=[Math]::Round($watch.Elapsed.TotalSeconds,2);stdout=$stdout;stderr=$stderr;command=@($Binary)+$Arguments}
 $child.Dispose()
}
foreach($file in (Get-ChildItem (Join-Path $copy 'backend_php') -Recurse -File -Filter '*.php')){
 $name='lint-'+($file.FullName.Substring($copy.Length+1) -replace '[^A-Za-z0-9]','-')
 Invoke-SourceCase $name $phpExecutable @('-l',('"'+$file.FullName+'"'))
}
Invoke-SourceCase 'mfa-challenge' $phpExecutable @('backend_php/tests/mfa_challenge_lock_test.php')
Invoke-SourceCase 'storage-recovery' $phpExecutable @('backend_php/tests/persistent_storage_recovery_test.php')
Invoke-SourceCase 'relational-migration' $phpExecutable @('backend_php/tests/relational_migration_integration.php')
Invoke-SourceCase 'audit-sha3' $phpExecutable @('backend_php/tests/audit_sha3_compat_test.php')
foreach($test in @('crypto_worker_node_test','onboarding_integration','smtp_config_integration','folder_api_integration','audit_table_columns_test','audit_ip_column_test')){
 Invoke-SourceCase $test 'D:\node.js\node.exe' @(('backend_php/tests/'+$test+'.mjs'))
}
Invoke-SourceCase 'crypto-rewrap' 'D:\node.js\node.exe' @('frontend/diagnostics/crypto-rewrap-test.mjs')
$passed=@($cases|Where-Object passed).Count
$report=@{project='Secure Vault';source=$source;copy=$copy;mode='operator supervised local QA';sandbox_container_executed=$false;synthetic_data=$true;cases=$cases;passed=$passed;failed=$cases.Count-$passed;all_passed=($passed -eq $cases.Count);completed_at=[DateTime]::Now.ToString('o')}
$reportPath=Join-Path $runtime 'reports/secure-vault-source-qa.json'
[IO.File]::WriteAllText($reportPath,($report|ConvertTo-Json -Depth 8),(New-Object Text.UTF8Encoding($false)))
$zip=Join-Path $runtime 'reports/secure-vault-source.zip'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
if(Test-Path -LiteralPath $zip){Remove-Item -LiteralPath $zip}
$archive=[IO.Compression.ZipFile]::Open($zip,[IO.Compression.ZipArchiveMode]::Create)
try{foreach($entry in $manifest){
 $file=Join-Path $copy $entry.path
 if((Get-FileHash -LiteralPath $file -Algorithm SHA256).Hash.ToLowerInvariant() -ne $entry.sha256){throw 'Source berubah saat diuji.'}
 [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive,$file,($entry.path -replace '\\','/'))|Out-Null
}}finally{$archive.Dispose()}
& (Join-Path $PSScriptRoot 'write-secure-vault-evidence.ps1')
Write-Output ('Secure Vault source QA: '+$passed+'/'+$cases.Count+' lulus. Laporan: '+$reportPath)
Write-Output ('ZIP source tanpa data privat: '+$zip)
if($passed -ne $cases.Count){exit 1}