param([ValidateSet('mysql','chrome')][string]$RuntimeKind='mysql')
. (Join-Path $PSScriptRoot 'docker-env.ps1')
Add-Type -AssemblyName System.Net.Http
Add-Type -TypeDefinition ([IO.File]::ReadAllText((Join-Path $PSScriptRoot 'WebRuntimeDownload.cs'))) -ReferencedAssemblies 'System.Net.Http'
$downloadRoot=Join-Path $projectRoot '.runtime/downloads'
if($RuntimeKind -eq 'mysql'){
 $url='https://cdn.mysql.com/Downloads/MySQL-8.4/mysql-8.4.13.1-winx64.zip';$total=281355352;$name='mysql-ready';$destination=Join-Path $runtime 'mysql'
}else{
 $manifest=Get-Content (Join-Path $downloadRoot 'chrome-source.json') -Raw|ConvertFrom-Json
 $url=($manifest.channels.Stable.downloads.chrome|Where-Object platform -eq 'win64').url
 $client=New-Object System.Net.Http.HttpClient
 $request=New-Object System.Net.Http.HttpRequestMessage([System.Net.Http.HttpMethod]::Head,$url)
 $response=$client.SendAsync($request).GetAwaiter().GetResult();$total=$response.Content.Headers.ContentLength
 $response.Dispose();$client.Dispose();$name='chrome-ready';$destination=Join-Path $runtime 'browser'
}
[CCGenSmallDownload]::Run($url,$downloadRoot,$name,$total).GetAwaiter().GetResult()
$zip=Join-Path $downloadRoot ($name+'.zip')
if($RuntimeKind -eq 'mysql' -and (Get-FileHash -LiteralPath $zip -Algorithm MD5).Hash.ToLowerInvariant() -ne 'd05e97a33b1bb0f49d88f09447bc3f9c'){throw 'Checksum resmi MySQL tidak cocok.'}
Expand-Archive -LiteralPath $zip -DestinationPath $destination -Force
Write-Output ($RuntimeKind+' runtime tersedia di D.')
