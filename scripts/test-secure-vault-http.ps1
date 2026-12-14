. (Join-Path $PSScriptRoot 'portable-env.ps1')
$reportPath=Join-Path $runtime 'reports/secure-vault-source-qa.json'
$report=Get-Content $reportPath -Raw|ConvertFrom-Json
$copy=$report.copy
if(!$copy.StartsWith((Join-Path $runtime 'secure-vault-source-'),[StringComparison]::OrdinalIgnoreCase)){throw 'Salinan source harus berada di runtime D.'}
$qa=Split-Path -Parent $copy;$env:SECURE_VAULT_DATA_DIR=Join-Path $qa 'http-data';$env:SECURE_VAULT_STORAGE_DIR=Join-Path $qa 'http-storage'
New-Item -ItemType Directory -Force -Path $env:SECURE_VAULT_DATA_DIR,$env:SECURE_VAULT_STORAGE_DIR|Out-Null
$bytes=New-Object byte[] 32;$rng=[Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes);$env:JWT_SECRET=([BitConverter]::ToString($bytes) -replace '-','')
$rng.GetBytes($bytes);$env:MFA_ENCRYPTION_KEY=[Convert]::ToBase64String($bytes);$rng.Dispose()
function Free-Port {$listener=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,0);$listener.Start();$port=$listener.LocalEndpoint.Port;$listener.Stop();return $port}
$processes=@();$cases=@()
try{
 foreach($kind in @('backend','frontend')){
  $port=Free-Port
  if($kind -eq 'backend'){$folder=Join-Path $copy 'backend_php';$route='index.php';$url='http://127.0.0.1:'+$port+'/api/health'}
  else{$folder=Join-Path $copy 'frontend';$route='router.php';$url='http://127.0.0.1:'+$port+'/'}
  $stderr=Join-Path $qa ('logs/http-'+$kind+'.stderr.log');$stdout=Join-Path $qa ('logs/http-'+$kind+'.stdout.log')
  $child=Start-Process -FilePath $phpExecutable -ArgumentList @('-S',('127.0.0.1:'+$port),'-t','.', $route) -WorkingDirectory $folder -WindowStyle Hidden -PassThru -RedirectStandardOutput $stdout -RedirectStandardError $stderr
  $processes+=$child;$success=$false;$response=$null
  for($i=0;$i -lt 20;$i++){try{$response=Invoke-WebRequest -UseBasicParsing $url -TimeoutSec 3;if($response.StatusCode -eq 200){$success=$true;break}}catch{};Start-Sleep -Milliseconds 300}
  if($kind -eq 'frontend' -and $success){$success=$response.Content -match 'Secure Vault'}
  $body=Join-Path $qa ('logs/http-'+$kind+'.response.txt');if($response){[IO.File]::WriteAllText($body,$response.Content,(New-Object Text.UTF8Encoding($false)))}
  $cases+=@{name='http-'+$kind;kind='HTTP smoke';passed=$success;exit_code=$(if($success){0}else{1});url=$url;response_file=$body;stderr=$stderr}
 }
}finally{foreach($child in $processes){$child.Refresh();if(!$child.HasExited){Stop-Process -Id $child.Id}}}
$old=@($report.cases|Where-Object {$_.name -notin @('http-backend','http-frontend')})
$report.cases=$old+$cases;$report.passed=@($report.cases|Where-Object passed).Count;$report.failed=$report.cases.Count-$report.passed;$report.all_passed=($report.failed -eq 0)
[IO.File]::WriteAllText($reportPath,($report|ConvertTo-Json -Depth 8),(New-Object Text.UTF8Encoding($false)))
& (Join-Path $PSScriptRoot 'write-secure-vault-evidence.ps1')
Write-Output ('HTTP checks: '+@($cases|Where-Object passed).Count+'/2. Total: '+$report.passed+'/'+$report.cases.Count)