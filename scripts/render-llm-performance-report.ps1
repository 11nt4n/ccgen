param([Parameter(Mandatory=$true)][string]$ReportPath)
. (Join-Path $PSScriptRoot 'docker-env.ps1')
$resolvedReport=[IO.Path]::GetFullPath($ReportPath)
$reportRoot=Join-Path $runtime 'reports'
if(!$resolvedReport.StartsWith($reportRoot+'\',[StringComparison]::OrdinalIgnoreCase)){throw 'Laporan harus berada di .runtime\reports pada D.'}
$report=Get-Content -LiteralPath $resolvedReport -Raw | ConvertFrom-Json
$lines=[Collections.Generic.List[string]]::new()
$lines.Add('# Hasil benchmark LLM lokal')
$lines.Add('')
$lines.Add('Model: '+$report.model+'. Data sintetis; SQLite memory terisolasi.')
$lines.Add('')
$lines.Add('Skenario lulus: '+$report.summary.passed_cases+'/'+$report.summary.completed_cases+'. PASS memeriksa kasus yang diuji; tidak ada SLA latensi atau klaim akurasi umum.')
$lines.Add('')
$lines.Add('| Skenario | Hasil | Total detik | Token/detik | Load detik | Prompt detik | Generasi detik | Token output |')
$lines.Add('| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |')
foreach($sample in $report.samples){
 $outcome=if($sample.passed){'LULUS'}else{'GAGAL'}
 $load=[Math]::Round($sample.ollama.load_duration/1e9,2)
 $prompt=[Math]::Round($sample.ollama.prompt_eval_duration/1e9,2)
 $generation=[Math]::Round($sample.ollama.eval_duration/1e9,2)
 $lines.Add('| '+$sample.case+' | '+$outcome+' | '+$sample.wall_seconds+' | '+$sample.generation_tokens_per_second+' | '+$load+' | '+$prompt+' | '+$generation+' | '+$sample.ollama.eval_count+' |')
}
$lines.Add('')
$lines.Add('## Pemeriksaan yang gagal')
$lines.Add('')
foreach($sample in $report.samples|Where-Object {!$_.passed}){
 $checks=($sample.checks.PSObject.Properties|Where-Object {$_.Value -eq $false}|ForEach-Object {$_.Name}) -join ', '
 $lines.Add('- '+$sample.case+': '+$checks+'. '+$sample.error)
}
$lines.Add('')
$lines.Add('## Batas pengujian')
$lines.Add('')
foreach($limit in $report.limitations){$lines.Add('- '+$limit)}
$lines.Add('')
$lines.Add('Hasil respons dan metrik lengkap: ['+[IO.Path]::GetFileName($resolvedReport)+']('+[IO.Path]::GetFileName($resolvedReport)+').')
$lines.Add('Metadata perangkat: [llm-performance-environment.json](llm-performance-environment.json).')
$encoding=New-Object System.Text.UTF8Encoding($false)
[IO.File]::WriteAllText([IO.Path]::ChangeExtension($resolvedReport,'.md'),($lines -join [Environment]::NewLine),$encoding)
[IO.File]::WriteAllText((Join-Path $reportRoot 'llm-performance-latest.md'),($lines -join [Environment]::NewLine),$encoding)
