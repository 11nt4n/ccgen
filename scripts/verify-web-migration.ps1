. (Join-Path $PSScriptRoot 'web-env.ps1')
$values=@{}
foreach($line in [IO.File]::ReadAllLines((Join-Path $projectRoot '.env'))){
 if($line -match '^(DEMO_ADMIN_EMAIL|DEMO_SEED_PASSWORD)=(.*)$'){
  $value=$Matches[2].Trim()
  if(($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))){$value=$value.Substring(1,$value.Length-2)}
  $values[$Matches[1]]=$value
 }
}
if(!$values.DEMO_ADMIN_EMAIL -or !$values.DEMO_SEED_PASSWORD){throw 'Kredensial akun uji lokal belum dikonfigurasi.'}
$base='http://127.0.0.1:8088'
$login=Invoke-WebRequest -UseBasicParsing ($base+'/login') -SessionVariable webSession -TimeoutSec 20
$token=[regex]::Match($login.Content,'name="_token"\s+value="([^"]+)"').Groups[1].Value
if(!$token){throw 'CSRF token login tidak ditemukan.'}
$response=Invoke-WebRequest -UseBasicParsing ($base+'/login') -Method Post -WebSession $webSession -Body @{_token=$token;email=$values.DEMO_ADMIN_EMAIL;password=$values.DEMO_SEED_PASSWORD} -TimeoutSec 30
if($response.BaseResponse.ResponseUri.AbsolutePath -ne '/dashboard'){throw 'Akun yang dimigrasikan gagal login.'}
$projects=Invoke-WebRequest -UseBasicParsing ($base+'/projects') -WebSession $webSession -TimeoutSec 20
if($projects.StatusCode -ne 200){throw 'Daftar proyek gagal dibaca.'}
$token=[regex]::Match($response.Content,'name="_token"\s+value="([^"]+)"').Groups[1].Value
$logout=Invoke-WebRequest -UseBasicParsing ($base+'/logout') -Method Post -WebSession $webSession -Body @{_token=$token} -TimeoutSec 20
if($logout.BaseResponse.ResponseUri.AbsolutePath -ne '/login'){throw 'Logout gagal.'}
$report=@{passed=$true;database='MySQL';migrationVerified=(Test-Path (Join-Path $webRoot 'migration-complete.json'));checks=@('Migrated account authenticates through HTTP login with CSRF','Dashboard and project list readable after migration','Logout returns to login');checkedAt=[DateTime]::Now.ToString('o')}
[IO.File]::WriteAllText((Join-Path $webRoot 'reports/migrated-login.json'),($report|ConvertTo-Json -Depth 4),(New-Object System.Text.UTF8Encoding($false)))
Write-Output 'Login akun hasil migrasi, dashboard, daftar proyek dan logout: LULUS.'
