# Sécurité
- Formulaires POST : jeton CSRF en session (`random_bytes`), comparé avec `hash_equals`, refus → 403.
- Actions destructrices (suppression) uniquement en POST.
- Mots de passe : `password_hash` / `password_verify`.
- Jamais de secret en dur ; ne jamais lire ni modifier `.env` (valeurs via config existante).
- Valider toute entrée côté serveur ; caster les ids en int.
- Faille vue dans un fichier qu'on modifie (injection, échappement sans ENT_QUOTES, CSRF manquant…) → la corriger ou la signaler à l'orchestrateur ; ne jamais la laisser en « suivi ».
