$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
$projectRoot = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot)).TrimEnd('\')
if ($projectRoot -ine 'D:\1. Kuliah\0. PKL\ccgen') { throw 'Run from the approved D: project only.' }
$iconDirectory = Join-Path $projectRoot 'public\icons'
New-Item -ItemType Directory -Path $iconDirectory -Force | Out-Null
foreach ($size in @(192, 512)) {
    $bitmap = New-Object System.Drawing.Bitmap($size, $size)
    $graphics = [System.Drawing.Graphics]::FromImage($bitmap)
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $graphics.Clear([System.Drawing.Color]::White)
    $outer = New-Object System.Drawing.Drawing2D.GraphicsPath
    $inner = New-Object System.Drawing.Drawing2D.GraphicsPath
    $pointsOuter = [System.Drawing.PointF[]]@(
        [System.Drawing.PointF]::new($size*0.50,$size*0.10),
        [System.Drawing.PointF]::new($size*0.82,$size*0.20),
        [System.Drawing.PointF]::new($size*0.78,$size*0.62),
        [System.Drawing.PointF]::new($size*0.66,$size*0.80),
        [System.Drawing.PointF]::new($size*0.50,$size*0.91),
        [System.Drawing.PointF]::new($size*0.34,$size*0.80),
        [System.Drawing.PointF]::new($size*0.22,$size*0.62),
        [System.Drawing.PointF]::new($size*0.18,$size*0.20)
    )
    $pointsInner = [System.Drawing.PointF[]]@(
        [System.Drawing.PointF]::new($size*0.50,$size*0.17),
        [System.Drawing.PointF]::new($size*0.75,$size*0.25),
        [System.Drawing.PointF]::new($size*0.71,$size*0.60),
        [System.Drawing.PointF]::new($size*0.60,$size*0.75),
        [System.Drawing.PointF]::new($size*0.50,$size*0.83),
        [System.Drawing.PointF]::new($size*0.40,$size*0.75),
        [System.Drawing.PointF]::new($size*0.29,$size*0.60),
        [System.Drawing.PointF]::new($size*0.25,$size*0.25)
    )
    $outer.AddPolygon($pointsOuter)
    $inner.AddPolygon($pointsInner)
    $dark = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(16, 30, 76))
    $blue = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(123, 173, 233))
    $white = New-Object System.Drawing.Pen([System.Drawing.Color]::White, [float]($size*0.055))
    $white.StartCap = [System.Drawing.Drawing2D.LineCap]::Round
    $white.EndCap = [System.Drawing.Drawing2D.LineCap]::Round
    $white.LineJoin = [System.Drawing.Drawing2D.LineJoin]::Round
    try {
        $graphics.FillPath($dark, $outer)
        $graphics.FillPath($blue, $inner)
        $graphics.DrawLines($white, [System.Drawing.PointF[]]@(
            [System.Drawing.PointF]::new($size*0.35,$size*0.50),
            [System.Drawing.PointF]::new($size*0.46,$size*0.61),
            [System.Drawing.PointF]::new($size*0.68,$size*0.37)
        ))
        $bitmap.Save((Join-Path $iconDirectory "app-$size.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    } finally {
        $white.Dispose(); $blue.Dispose(); $dark.Dispose(); $inner.Dispose(); $outer.Dispose(); $graphics.Dispose(); $bitmap.Dispose()
    }
}
Write-Output 'Generated 192px and 512px app icons.'