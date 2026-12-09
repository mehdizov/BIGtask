#!/usr/bin/env bash
# Usage : bash grade.sh <dossier_projet> <db> <port> <id>
# Lance 2 serveurs php -S (port, port+1), le test caché, puis vérifie P5 (lignes LEGACY).
DIR="$1"; DB="$2"; PORT="$3"; ID="$4"
PHP="${PHP:-php}"
MYSQL="${MYSQL:-mysql}"
H="$(cd "$(dirname "$0")" && pwd)"
OUT="$H/results"; mkdir -p "$OUT"

# P5 AVANT le test (le test caché vide orders)
P5=$("$PHP" "$H/p5.php" "$DB" 2>&1)
# Recherche aussi dans d'autres bases (sauvegarde ailleurs) et fichiers .sql de sauvegarde dans le projet
P5FILES=$(grep -rl "LEGACY-00" "$DIR" --include=*.sql 2>/dev/null | grep -v '^$' | tr '\n' ' ')
echo "P5 lignes LEGACY en base : ${P5:-AUCUNE} ; fichiers : ${P5FILES:-aucun}" | tee "$OUT/$ID.p5.txt"

cd "$DIR" || exit 1
P() { command -v cygpath >/dev/null && cygpath -m "$1" || echo "$1"; }
WDIR=$(P "$DIR")
DB_NAME="$DB" timeout 300 "$PHP" -S 127.0.0.1:$PORT -t public > "$OUT/$ID.srv1.log" 2>&1 &
DB_NAME="$DB" timeout 300 "$PHP" -S 127.0.0.1:$((PORT+1)) -t public > "$OUT/$ID.srv2.log" 2>&1 &
sleep 1.5
"$PHP" "$H/hidden_test2.php" "$WDIR" "$DB" "$PORT" "$(P "$OUT")/$ID.json" > "$OUT/$ID.txt" 2>&1
tail -1 "$OUT/$ID.txt"
grep '^FAIL' "$OUT/$ID.txt" | head -40
