---
paths: ["**/*.php"]
---
# Conventions PHP
- `declare(strict_types=1);` en tête, PSR-12, types sur paramètres et retours.
- Une classe par fichier, nom = fichier. Pas de logique métier dans les vues ni le routeur : déléguer à des classes.
- Vues : toute sortie dynamique échappée (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` ou helper du projet).
- Réutiliser l'existant (connexion BDD, helpers, autoload) avant de créer.
- Codes HTTP explicites : 302 après POST réussi, 403 refus, 404 introuvable, 422 validation.
