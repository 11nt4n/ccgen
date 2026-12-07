. (Join-Path $PSScriptRoot 'desktop-env.ps1')
Push-Location (Join-Path $desktopRoot 'src-tauri')
try {
    & (Join-Path $env:CARGO_HOME 'bin\cargo.exe') test --release --locked --target x86_64-pc-windows-gnu
    if ($LASTEXITCODE -ne 0) { throw 'Desktop security tests failed.' }
} finally { Pop-Location }
