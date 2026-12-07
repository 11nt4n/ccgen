. (Join-Path $PSScriptRoot 'web-env.ps1')
$browser=Join-Path $runtime 'browser\chrome-win64\chrome.exe'
if(!(Test-Path -LiteralPath $browser)){throw 'Browser portable D tidak tersedia. Buka http://127.0.0.1:8088/login pada browser Anda.'}
$profile=Join-Path $webRoot 'browser-profile'
$downloadDirectory=Join-Path $webRoot 'downloads'
New-Item -ItemType Directory -Force -Path (Join-Path $profile 'Default'),$downloadDirectory|Out-Null
$preferencesPath=Join-Path $profile 'Default\Preferences'
if(!(Test-Path -LiteralPath $preferencesPath)){
 $preferences=@{download=@{default_directory=$downloadDirectory;prompt_for_download=$true};browser=@{check_default_browser=$false};credentials_enable_service=$false;profile=@{password_manager_enabled=$false}}
 [IO.File]::WriteAllText($preferencesPath,($preferences|ConvertTo-Json -Depth 6),(New-Object System.Text.UTF8Encoding($false)))
}
$arguments=@('--no-first-run','--no-default-browser-check','--disable-background-networking','--disable-component-update','--disable-sync','--disable-breakpad','--disable-crash-reporter',('--user-data-dir="'+$profile+'"'),'--new-window','http://127.0.0.1:8088/login')
Start-Process -FilePath $browser -ArgumentList $arguments -WorkingDirectory $webRoot -WindowStyle Normal
Write-Output 'Browser CCGen dibuka. Profil unduhan/cache browser menggunakan D.'
