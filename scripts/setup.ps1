$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$example = Join-Path $projectRoot '.env.example'
$target = Join-Path $projectRoot '.env'
if (Test-Path -LiteralPath $target) {
    Write-Output '.env already exists; left unchanged.'
    exit 0
}

function New-RandomBytes([int]$count) {
    $bytes = New-Object byte[] $count
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return ,$bytes
}

function New-HexSecret([int]$count) {
    return -join ((New-RandomBytes $count) | ForEach-Object { $_.ToString('x2') })
}

$content = [IO.File]::ReadAllText($example)
$content = $content.Replace('APP_KEY=', 'APP_KEY=base64:' + [Convert]::ToBase64String((New-RandomBytes 32)))
$content = $content.Replace('DB_PASSWORD=change-me', 'DB_PASSWORD=' + (New-HexSecret 24))
$content = $content.Replace('DB_ROOT_PASSWORD=change-root-password', 'DB_ROOT_PASSWORD=' + (New-HexSecret 24))
[IO.File]::WriteAllText($target, $content, (New-Object System.Text.UTF8Encoding($false)))
Write-Output '.env created with random APP_KEY and database passwords.'
