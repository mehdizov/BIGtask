---
name: bigtask-v2c
description: Gros chantier v2c (v2b + tâches regroupées, revues par lot, tester borné) — cadrage groupé puis PLAN-<feature>.md, exécution orchestrée par Opus (agents Sonnet backend-dev/frontend-dev/tester), revue par lot, garde-fous .claude/.
disable-model-invocation: false
---

Tâche : $ARGUMENTS

Tu ORCHESTRES, tu ne codes pas. Le contexte stable vit dans CLAUDE.md et .claude/rules/ du projet : ne pas le répéter ici ni dans les prompts d'agents.
Chaque agent neuf coûte ~17 k tokens fixes : MOINS d'agents, mieux remplis.

## 0. SOCLE PROJET (si absent ou incomplet)
- Vérifier CLAUDE.md (< 200 lignes), .claude/rules/, .claude/settings.json.
- Manquant → proposer création depuis `templates/` de ce skill (rules adaptées à la stack, settings.json FUSIONNÉ jamais écrasé, hooks copiés dans .claude/hooks/). Écrire après OK.

## 1. CADRAGE (aucun code)
- Explorer le minimum (Grep ciblé, `scout` si recherche large).
- Poser TOUTES les questions en UN lot, groupées selon la trame : stack → objectif → pour chaque fonctionnalité : problématique / résultat espéré / « suggestions ou ta solution ? ».
- Suggestions demandées → 2-3 options avec compromis, une recommandée.
- Écrire `PLAN-<feature>.md` selon `templates/PLAN-template.md`. Chaque tâche : agent, dépendances, risque (H = backend/BDD/sécurité, B = front simple), LOT.
- Découpage : 3 à 5 tâches de dev + 1 tâche tests. Regrouper ce qui partage fichiers ou contexte (ex. migrations + auth ; API + service). Pas de micro-tâche : un petit correctif va dans la tâche voisine.
- Lots : 2 lots max — Lot A = fondations à risque (schéma BDD, auth/sessions, CSRF), Lot B = le reste. Une revue par lot, pas par tâche.
- Failles déjà présentes dans les fichiers que la feature touche (SQLi, échappement, hash faible…) → leur correction est DANS une tâche du PLAN dès le cadrage.
- STOP : aucune exécution sans validation explicite.

## 2. EXÉCUTION
- Outil Agent uniquement (jamais une session). Agent NEUF par tâche, jamais de SendMessage : le PLAN porte l'état.
- Agent = colonne du PLAN (`backend-dev`, `frontend-dev`, `tester` ; `coder` si stack hors PHP).
- Tâches sans dépendance ni fichier commun → lancées en parallèle dans UN message.
- Prompt dev : « Projet <chemin>. Lis PLAN-<feature>.md, tâche T<n> uniquement. Vérifie ton code par `php -l` + 1 à 3 appels ciblés (pas de suite de tests complète). Ne modifie pas le PLAN, ne commite pas. Rapport ≤ 10 lignes. »
- SEUL toi écris le PLAN : statut + décisions mis à jour après CHAQUE événement.
- Ne pas relire les fichiers modifiés par les agents.

## 3. REVUE PAR LOT
- Quand toutes les tâches d'un lot sont faites → UN `reviewer` NEUF pour le lot. Prompt : « Projet <chemin>. Lis PLAN-<feature>.md. Revue du lot <X> : tâches T.., critères C... Lis `git diff` + fichiers non suivis du lot, pas le reste du projet. Checklist obligatoire : requêtes préparées partout (aucune variable concaténée dans du SQL, y compris le code existant touché), échappement HTML `ENT_QUOTES`, CSRF + `hash_equals`, hash de mot de passe (`password_hash`), aucune donnée existante détruite (DROP/TRUNCATE/DELETE, table remplacée), prix/total recalculés côté serveur, validations (bornes, quantités > 0). Rapport ≤ 15 lignes. »
- Lot B : la revue couvre aussi la cohérence d'ensemble (routes ↔ vues ↔ contrats) = revue finale. Pas d'autre revue.
- REFUSÉ → remarques copiées sous les tâches dans le PLAN → UN agent dev NEUF corrige toutes les remarques du lot (regroupées par agent si back et front) → re-revue NEUVE limitée aux remarques (« vérifie uniquement ces points : … »).
- Le tester ne remplace pas la revue sécurité ; la revue ne relance pas la suite de tests.

## 3bis. FAILLES DÉCOUVERTES
- Faille trouvée (par un agent, le reviewer ou toi) dans un fichier touché par la feature → corrigée dans ce chantier (ajoutée au correctif du lot), OU question posée à l'utilisateur. JAMAIS « suivi hors périmètre ».
- Faille hors des fichiers touchés → listée dans le récap final.

## 4. TESTS (tester borné)
- Tâche tests après le lot B (peut partir en parallèle de la revue du lot B si aucun fichier commun).
- Prompt : « Projet <chemin>. Lis PLAN-<feature>.md, tâche T<n>. Un test par critère, regroupés en peu de fichiers. Budget : écrire, lancer la suite complète UNE fois, corriger tes propres tests, relancer UNE fois. Échec venant du code de production → ne le corrige pas, ne cherche pas plus loin : liste `test — symptôme` et arrête. Serveur HTTP de test : `timeout` obligatoire. Rapport ≤ 10 lignes. »
- Échecs côté code → UN agent dev NEUF corrige (regroupé avec un éventuel refus de revue du lot B) → TOI tu relances la suite une fois (sortie filtrée), sans nouveau tester sauf test manifestement faux.

## 5. BOUCLE
- Max 2 refus par lot → statut BLOQUÉ, décision demandée à l'utilisateur.

## 6. FIN
- Tests complets (sortie filtrée), critères cochés.
- Récap : UNIQUEMENT fichiers créés/modifiés (`git status --short`) + message de commit proposé. NE PAS commiter sans accord. Conseiller `/clear`.
