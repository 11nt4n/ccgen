$project=Split-Path -Parent $PSScriptRoot
if($project -ine 'D:\1. Kuliah\0. PKL\ccgen'){throw 'Bukti harus dibuat dari proyek D.'}
$root=Join-Path $project '.runtime/reports'
$r=Get-Content (Join-Path $root 'secure-vault-source-qa.json') -Raw|ConvertFrom-Json
$sha=(Get-FileHash -LiteralPath (Join-Path $root 'secure-vault-source.zip') -Algorithm SHA256).Hash.ToLowerInvariant()
$text='SECURE VAULT: ACTUAL OPERATOR QA RESULTS'+[Environment]::NewLine
$text+='Mode: supervised local QA on a D-drive snapshot; NOT container sandbox execution.'+[Environment]::NewLine
$text+='Archive SHA-256: '+$sha+[Environment]::NewLine+'Snapshot: '+$r.copy+[Environment]::NewLine
$text+='Synthetic data only. Original product files unchanged. Only the listed checks were performed.'+[Environment]::NewLine
$text+='Passed: '+$r.passed+'; failed: '+$r.failed+[Environment]::NewLine
foreach($case in $r.cases){$text+=($case.name+' | exit='+$case.exit_code+' | passed='+$case.passed)+[Environment]::NewLine}
foreach($case in @($r.cases|Where-Object {!$_.passed})){
 $detail='Open finding: '+$case.name+' failed. Review its private execution logs.'
 if($case.stderr -and (Test-Path -LiteralPath $case.stderr) -and ([IO.File]::ReadAllText($case.stderr).Contains('Rantai audit rusak'))){$detail+=' The test reported an invalid audit chain after folder operations; audit integrity is NOT verified.'}
 $text+=$detail+[Environment]::NewLine
}
$text+='Passing selected checks does not establish certification, full code coverage or absence of vulnerabilities.'
[IO.File]::WriteAllText((Join-Path $root 'secure-vault-execution-evidence.txt'),$text,(New-Object Text.UTF8Encoding($false)))