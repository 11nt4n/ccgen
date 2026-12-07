. (Join-Path $PSScriptRoot 'desktop-env.ps1')
$compiler = Join-Path $runtime 'toolchain\mingw64\bin\gcc.exe'
$specs = (& $compiler -dumpspecs) -join "`n"
if ($LASTEXITCODE -ne 0) { throw 'Cannot read compiler configuration.' }
# GCC's optional default manifest uses an unquoted path when installed in a folder
# containing spaces. Tauri embeds the Windows manifest into its resource object.
$specs = $specs.Replace('%{!shared:%:if-exists(default-manifest.o%s)}', '')
$version = (& $compiler -dumpversion).Trim()
$specsPath = Join-Path $runtime ('toolchain\mingw64\lib\gcc\x86_64-w64-mingw32\' + $version + '\specs')
[IO.File]::WriteAllText($specsPath, $specs + "`n", (New-Object System.Text.UTF8Encoding($false)))

$wrapperSource=Join-Path $desktopRoot 'tools\windres.rs'
$wrapperOutput=Join-Path $runtime 'toolchain\compat\windres.exe'
New-Item -ItemType Directory -Path (Split-Path -Parent $wrapperOutput) -Force | Out-Null
& (Join-Path $env:CARGO_HOME 'bin\rustc.exe') $wrapperSource -O -o $wrapperOutput
if ($LASTEXITCODE -ne 0) { throw 'Resource compiler adapter build failed.' }