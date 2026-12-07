. (Join-Path $PSScriptRoot 'desktop-env.ps1')
$version='158.0.4370.45'
$folderName='Microsoft.WebView2.FixedVersionRuntime.'+$version+'.x64'
$source=Join-Path (Join-Path $runtime 'webview2') $folderName
$executable=Join-Path $source 'msedgewebview2.exe'
if (!(Test-Path -LiteralPath $executable)) {
    $archive=Join-Path $runtime ('webview2-'+$version+'-x64.cab')
    $expectedLength=438192275
    $expectedHash='a7d41bc8b51f5594130113c8e218742a2762fbc74c4ee4c2a4e59b9ec172aff5'
    $existing=if(Test-Path -LiteralPath $archive){(Get-Item -LiteralPath $archive).Length}else{0}
    if ($existing -gt $expectedLength) { throw 'Unexpected WebView2 archive size.' }
    if ($existing -lt $expectedLength) {
        $request=[Net.HttpWebRequest]::Create('https://msedge.sf.dl.delivery.mp.microsoft.com/filestreamingservice/files/4fe269a2-de5a-488b-b6a0-9d9a42d641b8/Microsoft.WebView2.FixedVersionRuntime.158.0.4370.45.x64.cab')
        $request.Timeout=300000
        $request.ReadWriteTimeout=300000
        if ($existing -gt 0) { $request.AddRange([long]$existing) }
        $response=$request.GetResponse()
        try {
            if ($existing -gt 0 -and ($response.StatusCode -ne [Net.HttpStatusCode]::PartialContent -or !$response.Headers['Content-Range'].StartsWith('bytes '+$existing+'-'))) {
                throw 'Server did not honor the runtime download resume.'
            }
            $mode=if($existing -gt 0){[IO.FileMode]::Append}else{[IO.FileMode]::Create}
            $output=[IO.File]::Open($archive,$mode,[IO.FileAccess]::Write)
            try { $response.GetResponseStream().CopyTo($output) } finally { $output.Dispose() }
        } finally { $response.Dispose() }
    }
    if ((Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash -ine $expectedHash) { throw 'WebView2 checksum mismatch.' }
    $destination=Join-Path $runtime 'webview2'
    New-Item -ItemType Directory -Path $destination -Force | Out-Null
    & expand.exe $archive '-F:*' $destination | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'WebView2 extraction failed.' }
}
$signature=Get-AuthenticodeSignature -LiteralPath $executable
if ($signature.Status -ne 'Valid' -or $signature.SignerCertificate.Subject -notmatch 'O=Microsoft Corporation') {
    throw 'The WebView2 runtime must have a valid Microsoft signature.'
}
$junction=Join-Path $desktopRoot 'src-tauri\webview2'
if (Test-Path -LiteralPath $junction) {
    $item=Get-Item -LiteralPath $junction -Force
    if ($item.LinkType -ne 'Junction' -or @($item.Target)[0] -ine $source) {
        throw 'Unexpected desktop runtime junction target.'
    }
} else {
    New-Item -ItemType Junction -Path $junction -Target $source | Out-Null
}
Write-Output ('Microsoft WebView2 '+$version+' is verified and ready on D:.')
