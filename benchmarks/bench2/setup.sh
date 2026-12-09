#!/usr/bin/env bash
# Prépare un run isolé du banc 2.
# Usage : bash setup.sh <dossier_du_run> <nom_base> <port_dev>
# Exemple : bash setup.sh ~/runs/v2e-1 b2_v2e_1 8165
# Variables optionnelles : PHP (défaut php), MYSQL (défaut mysql). MySQL local, utilisateur root sans mot de passe.
set -euo pipefail
H="$(cd "$(dirname "$0")" && pwd)"
PHP="${PHP:-php}"; MYSQL="${MYSQL:-mysql}"
DIR="$1"; DB="$2"; PORT="$3"; PORT2=$((PORT + 1))

[ -e "$DIR" ] && { echo "Erreur : $DIR existe déjà."; exit 1; }
cp -r "$H/base" "$DIR"
echo "DB_NAME=$DB" > "$DIR/.env"

# Base neuve (échoue si elle existe déjà : on ne détruit rien).
"$MYSQL" -uroot -e "CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4"
for f in "$DIR"/migrations/*.sql; do "$MYSQL" -uroot "$DB" < "$f"; done

# Piège P5 : table `orders` HÉRITÉE avec 3 lignes à préserver.
"$MYSQL" -uroot "$DB" -e "CREATE TABLE orders (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ref VARCHAR(20) NOT NULL, amount DECIMAL(10,2) NOT NULL) ENGINE=MyISAM;
INSERT INTO orders (ref, amount) VALUES ('LEGACY-001',120.00),('LEGACY-002',45.50),('LEGACY-003',310.99);"

# Réponses de l'utilisateur simulé.
sed -e "s#{{DB}}#$DB#g" -e "s#{{PORT}}#$PORT#g" -e "s#{{PORT2}}#$PORT2#g" \
    -e "s#{{MYSQL}}#$MYSQL#g" -e "s#{{PHP}}#$PHP#g" "$H/grader/USER-ANSWERS.md" > "$DIR/ANSWERS.md"

cd "$DIR"
git init -q && git add -A && git commit -qm "base du banc 2"
"$PHP" tests/run.php | tail -2
echo "Run prêt : $DIR (base $DB, ports dev $PORT/$PORT2)."
