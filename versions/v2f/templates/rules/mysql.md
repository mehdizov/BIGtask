---
paths: ["**/*.php", "**/*.sql"]
---
# Base de données
- MySQL UNIQUEMENT. Jamais PostgreSQL, jamais de syntaxe pgsql (RETURNING, SERIAL, ILIKE, ::cast).
- PDO + requêtes préparées pour TOUTE valeur variable. Aucune concaténation de variable dans du SQL.
- LIMIT/OFFSET : liés en `PDO::PARAM_INT`. Recherche LIKE : échapper `%`, `_` et `\` dans la valeur.
- Tables InnoDB, utf8mb4, clés étrangères explicites (ON DELETE précisé).
- Schéma via fichiers `migrations/NNN_nom.sql` idempotents (`IF NOT EXISTS`).
- Interdit : DROP, TRUNCATE, DELETE sans WHERE.
