# PreToolUse Bash : bloque DROP / TRUNCATE (exit 2 = refus renvoyé à Claude)
$raw = [Console]::In.ReadToEnd()
try { $cmd = ($raw | ConvertFrom-Json).tool_input.command } catch { exit 0 }
if ($cmd -match '(?i)\b(DROP\s+(TABLE|DATABASE|SCHEMA)|TRUNCATE\s+(TABLE\s+)?\w)') {
  [Console]::Error.WriteLine("Bloqué par guard-sql : DROP/TRUNCATE interdit. Demander à l'utilisateur de l'exécuter lui-même.")
  exit 2
}
exit 0
