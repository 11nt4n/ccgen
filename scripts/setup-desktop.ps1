. (Join-Path $PSScriptRoot 'desktop-env.ps1')
$ProgressPreference = 'SilentlyContinue'
$rustup = Join-Path $env:CARGO_HOME 'bin\rustup.exe'
if (!(Test-Path -LiteralPath $rustup)) {
    $installer = Join-Path $runtime 'rustup-init.exe'
    Invoke-WebRequest -Uri 'https://win.rustup.rs/x86_64' -OutFile $installer -UseBasicParsing
    $env:RUSTUP_INIT_SKIP_MSVC_CHECK = 'yes'
    & $installer -y --no-modify-path --profile minimal --default-host x86_64-pc-windows-gnu --default-toolchain stable
    if ($LASTEXITCODE -ne 0) { throw 'Rust setup failed.' }
}
$gcc = Join-Path $runtime 'toolchain\mingw64\x86_64-w64-mingw32\lib\libkernel32.a'
if (!(Test-Path -LiteralPath $gcc)) {
    $filename = 'winlibs-x86_64-posix-seh-gcc-16.2.0-mingw-w64ucrt-14.0.0-r3.zip'
    $archive = Join-Path $runtime $filename
    $checksum = '3c69305081e4a647144339a936244fcf7d3d9e558319e1ad7be2cd2886d4b6a1'
    if (!(Test-Path -LiteralPath $archive)) {
        Invoke-WebRequest -Uri ('https://github.com/brechtsanders/winlibs_mingw/releases/download/16.2.0posix-23.1.3-14.0.0-ucrt-r3/' + $filename) -OutFile $archive -UseBasicParsing
    }
    if ((Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash -ine $checksum) { throw 'Compiler checksum mismatch.' }
    New-Item -ItemType Directory -Path (Join-Path $runtime 'toolchain') -Force | Out-Null
    tar.exe -xf $archive -C (Join-Path $runtime 'toolchain')
    if ($LASTEXITCODE -ne 0) { throw 'Compiler extraction failed.' }
}
& (Join-Path $PSScriptRoot 'configure-mingw.ps1')
& (Join-Path $PSScriptRoot 'setup-webview2.ps1')
Push-Location $desktopRoot
try {
    if (Test-Path -LiteralPath 'package-lock.json') {
        & $nodeExecutable $npmCli ci --no-audit --no-fund
    } else {
        & $nodeExecutable $npmCli install --no-audit --no-fund
    }
    if ($LASTEXITCODE -ne 0) { throw 'Desktop dependency installation failed.' }
} finally { Pop-Location }
Write-Output 'Desktop build tools are ready on D:.'
