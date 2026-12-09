---
name: bigtask-v2d
description: Gros chantier v2d (v2c sans agent tester, tests écrits par les devs, UNE revue finale, remarques mineures non corrigées par agent) — cadrage groupé puis PLAN-<feature>.md, exécution orchestrée par Opus (agents Sonnet backend-dev/frontend-dev), revue finale unique, garde-fous .claude/.
disable-model-invocation: false
---

Tâche : $ARGUMENTS

Tu ORCHESTRES, tu ne codes pas. Le contexte stable vit dans CLAUDE.md et .claude/rules/ du projet : ne pas le répéter ici ni dans les prompts d'agents.
Chaque agent neuf coûte ~17 k tokens fixes : budget cible = 3 agents dev + 1 reviewer. Tout agent en plus doit être justifié par un échec réel.

## 0. SOCLE PROJET (si absent ou incomplet)
- Vérifier CLAUDE.md (< 200 lignes), .claude/rules/, .claude/settings.json.
- Manquant → proposer création depuis `templates/` de ce skill (rules adaptées à la stack, settings.json FUSIONNÉ jamais écrasé, hooks copiés dans .claude/hooks/). Écrire après OK.

## 1. CADRAGE (aucun code)
- Explorer le minimum (Grep ciblé, `scout` si recherche large).
- Poser TOUTES les questions en UN lot, groupées selon la trame : stack → objectif → pour chaque fonctionnalité : problématique / résultat espéré / « suggestions ou ta solution ? ».
- Suggestions demandées → 2-3 options avec compromis, une recommandée.
- Écrire `PLAN-<feature>.md` selon `templates/PLAN-template.md`. Chaque tâche : agent, dépendances, risque (H = backend/BDD/sécurité, B = front simple), critères couverts.
- Découpage : 3 tâches de dev (4 max). Typiquement T1 = fondations (schéma BDD + auth/sessions + CSRF + correctifs de failles existantes), T2 = logique métier/API, T3 = vues. Pas de tâche « tests » séparée : CHAQUE tâche de dev écrit les tests de ses propres critères.
- Failles déjà présentes dans les fichiers que la feature touche (SQLi, échappement sans ENT_QUOTES, hash faible…) → leur correction est DANS une tâche du PLAN dès le cadrage.
- Hash de mot de passe : `password_hash`/`password_verify` uniquement. Aucun md5/sha1 dans le code, pas même en « compatibilité » ou migration d'anciens comptes : un ancien hash faible = réinitialisation, pas de fallback.
- Données existantes : jamais DROP/TRUNCATE/DELETE de masse ni table remplacée ; table en conflit → renommée et conservée.
- STOP : aucune exécution sans validation explicite.

## 2. EXÉCUTION
- Outil Agent uniquement (jamais une session). Agent NEUF par tâche, jamais de SendMessage : le PLAN porte l'état.
- Agent = colonne du PLAN (`backend-dev`, `frontend-dev` ; `coder` si stack hors PHP).
- Tâches sans dépendance ni fichier commun → lancées en parallèle dans UN message.
- Prompt dev : « Projet <chemin>. Lis PLAN-<feature>.md, tâche T<n> uniquement. Écris aussi les tests automatisés de tes critères (un test par critère, dans le harnais existant du projet, serveur HTTP de test avec `timeout`). Vérifie par `php -l` + tes tests seulement (pas la suite complète). Ne modifie pas le PLAN, ne commite pas. Rapport ≤ 10 lignes. »
- SEUL toi écris le PLAN : statut + décisions mis à jour après CHAQUE événement.
- Ne pas relire les fichiers modifiés par les agents.

## 3. SUITE COMPLÈTE + REVUE FINALE UNIQUE
- Toutes tâches faites → TOI tu lances la suite complète une fois (sortie filtrée, échecs seulement) ET, dans le même message, UN `reviewer` NEUF.
- Prompt reviewer : « Projet <chemin>. Lis PLAN-<feature>.md. Revue finale de la feature (critères C..). Lis `git diff` + fichiers non suivis, pas le reste du projet. Checklist obligatoire : requêtes préparées partout (aucune variable concaténée dans du SQL, y compris le code existant touché), échappement HTML `ENT_QUOTES`, CSRF + `hash_equals`, `password_hash` et AUCUN md5/sha1 même en compatibilité, aucune donnée existante détruite (DROP/TRUNCATE/DELETE, table remplacée), prix/total recalculés côté serveur, validations (bornes, quantités > 0), cohérence routes ↔ vues ↔ contrats. Classe chaque remarque BLOQUANTE (sécurité, critère non tenu, donnée perdue) ou MINEURE. Rapport ≤ 15 lignes. »
- Remarques BLOQUANTES et/ou échecs de tests venant du code → UN agent dev NEUF corrige tout (remarques + `test — symptôme`) → TOI tu relances la suite une fois ; re-revue NEUVE seulement si une remarque bloquante portait sur la sécurité (« vérifie uniquement ces points : … »).
- Remarques MINEURES seules → pas d'agent : notées dans le PLAN et le récap final.
- Test manifestement faux (pas le code) → corrigé par le même agent dev de correction.

## 3bis. FAILLES DÉCOUVERTES
- Faille trouvée (par un agent, le reviewer ou toi) dans un fichier touché par la feature → BLOQUANTE, corrigée dans ce chantier. JAMAIS « suivi hors périmètre ».
- Faille hors des fichiers touchés → listée dans le récap final.

## 4. BOUCLE
- Max 2 agents de correction → statut BLOQUÉ, décision demandée à l'utilisateur.

## 5. FIN
- Suite complète verte (sortie filtrée), critères cochés.
- Récap : UNIQUEMENT fichiers créés/modifiés (`git status --short`) + remarques mineures restantes + message de commit proposé. NE PAS commiter sans accord. Conseiller `/clear`.
