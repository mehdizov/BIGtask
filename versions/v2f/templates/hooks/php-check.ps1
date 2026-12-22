# PostToolUse : phpstan / phpcs sur le fichier PHP édité, seulement si présents dans vendor/bin
$raw = [Console]::In.ReadToEnd()
try { $f = ($raw | ConvertFrom-Json).tool_input.file_path } catch { exit 0 }
if (-not $f -or [IO.Path]::GetExtension($f) -ne '.php') { exit 0 }
$out = @()
if (Test-Path 'vendor/bin/phpstan') { $out += php vendor/bin/phpstan analyse --no-progress --error-format=raw $f 2>&1; if ($LASTEXITCODE) { $bad = 1 } }
if (Test-Path 'vendor/bin/phpcs')   { $out += php vendor/bin/phpcs -q --report=emacs $f 2>&1;   if ($LASTEXITCODE) { $bad = 1 } }
if ($bad) { [Console]::Error.WriteLine((($out | Select-Object -First 20) -join "`n")); exit 2 }
exit 0
