param([switch]$PullModel)
. (Join-Path $PSScriptRoot 'docker-env.ps1')
$binary=Join-Path $runtime 'ollama-portable\cpu\ollama.exe'
if(!(Test-Path -LiteralPath $binary)){throw 'Ollama portable belum tersedia di .runtime\ollama-portable\cpu. Gunakan arsip resmi Ollama Windows CPU.'}
$aiHome=Join-Path $runtime 'ollama-home'
$modelRoot=Join-Path $runtime 'ollama-models'
$logRoot=Join-Path $runtime 'reports'
New-Item -ItemType Directory -Force -Path $aiHome,$modelRoot,$logRoot | Out-Null
$settings=@{
 OLLAMA_HOST='127.0.0.1:11435';OLLAMA_MODELS=$modelRoot;OLLAMA_NO_CLOUD='1';
 OLLAMA_NUM_PARALLEL='1';OLLAMA_MAX_LOADED_MODELS='1';OLLAMA_CONTEXT_LENGTH='4096';OLLAMA_KEEP_ALIVE='2m';
 OLLAMA_TMPDIR=(Join-Path $runtime 'tmp');TEMP=(Join-Path $runtime 'tmp');TMP=(Join-Path $runtime 'tmp');
 USERPROFILE=$aiHome;LOCALAPPDATA=(Join-Path $aiHome 'local');APPDATA=(Join-Path $aiHome 'roaming');
 CUDA_VISIBLE_DEVICES='-1';GGML_VK_VISIBLE_DEVICES='-1'
}
$previous=@{}
foreach($key in $settings.Keys){$previous[$key]=[Environment]::GetEnvironmentVariable($key,'Process');[Environment]::SetEnvironmentVariable($key,$settings[$key],'Process')}
try{
 $ready=$false
 try{$null=Invoke-RestMethod -Uri 'http://127.0.0.1:11435/api/version' -TimeoutSec 3;$ready=$true}catch{}
 if(!$ready){
  $process=Start-Process -FilePath $binary -ArgumentList 'serve' -WorkingDirectory (Split-Path -Parent $binary) -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $logRoot 'ollama-portable.stdout.log') -RedirectStandardError (Join-Path $logRoot 'ollama-portable.stderr.log')
  [IO.File]::WriteAllText((Join-Path $runtime 'ollama-portable\server.pid'),[string]$process.Id)
  for($i=0;$i -lt 30;$i++){
   Start-Sleep -Seconds 1
   try{$null=Invoke-RestMethod -Uri 'http://127.0.0.1:11435/api/version' -TimeoutSec 2;$ready=$true;break}catch{}
   if($process.HasExited){throw 'Ollama gagal dimulai; periksa .runtime\reports\ollama-portable.stderr.log'}
  }
 }
 if(!$ready){throw 'Ollama belum siap.'}
 if($PullModel){
  & $binary pull qwen3.5:9b
  if($LASTEXITCODE -ne 0){throw 'Unduhan model belum selesai; jalankan ulang perintah ini untuk melanjutkan.'}
 }
 & $binary list
 Write-Output 'Ollama CPU lokal: http://127.0.0.1:11435. Model, home, cache dan log di D.'
}finally{
 foreach($key in $previous.Keys){[Environment]::SetEnvironmentVariable($key,$previous[$key],'Process')}
}
