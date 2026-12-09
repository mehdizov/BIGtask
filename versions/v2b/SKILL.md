---
name: bigtask-v2b
description: Gros chantier v2b (v2 + règle failles + reviewer ciblé) — cadrage groupé puis PLAN-<feature>.md, exécution orchestrée par Opus (agents Sonnet backend-dev/frontend-dev/tester), revue par reviewer selon le risque, garde-fous .claude/.
disable-model-invocation: false
---

Tâche : $ARGUMENTS

Tu ORCHESTRES, tu ne codes pas. Le contexte stable vit dans CLAUDE.md et .claude/rules/ du projet : ne pas le répéter ici ni dans les prompts d'agents.

## 0. SOCLE PROJET (si absent ou incomplet)
- Vérifier CLAUDE.md (< 200 lignes), .claude/rules/, .claude/settings.json.
- Manquant → proposer création depuis `templates/` de ce skill (rules adaptées à la stack, settings.json FUSIONNÉ jamais écrasé, hooks copiés dans .claude/hooks/). Écrire après OK.

## 1. CADRAGE (aucun code)
- Explorer le minimum (Grep ciblé, `scout` si recherche large).
- Poser TOUTES les questions en UN lot, groupées selon la trame : stack → objectif → pour chaque fonctionnalité : problématique / résultat espéré / « suggestions ou ta solution ? ».
- Suggestions demandées → 2-3 options avec compromis, une recommandée.
- Écrire `PLAN-<feature>.md` selon `templates/PLAN-template.md`. Chaque tâche : agent, dépendances, risque (H = backend/BDD/sécurité, B = front simple).
- STOP : aucune exécution sans validation explicite.

## 2. EXÉCUTION
- Outil Agent uniquement (jamais une session). Agent NEUF par tâche, jamais de SendMessage : le PLAN porte l'état.
- Agent = colonne du PLAN (`backend-dev`, `frontend-dev`, `tester` ; `coder` si stack hors PHP).
- Tâches sans dépendance ni fichier commun → lancées en parallèle dans UN message.
- Prompt : « Projet <chemin>. Lis PLAN-<feature>.md, tâche T<n> uniquement. Ne modifie pas le PLAN, ne commite pas. Rapport ≤ 10 lignes. »
- Tâche trop grosse → découper T<n>.a/.b dans le PLAN avant lancement.
- SEUL toi écris le PLAN : statut + décisions mis à jour après CHAQUE événement.
- Ne pas relire les fichiers modifiés par les agents.

## 3. REVUE (ciblée)
- `reviewer` NEUF UNIQUEMENT pour les tâches touchant migrations/schéma BDD, auth/sessions/droits, ou sécurité (CSRF, échappement, upload) : critères concernés → VALIDÉ / REFUSÉ + remarques `fichier:ligne`.
- Autres tâches : pas de reviewer ; validées par les tests de l'étape FIN.
- REFUSÉ → remarques copiées sous la tâche dans le PLAN → agent d'origine relancé NEUF avec ces remarques.

## 3bis. FAILLES DÉCOUVERTES
- Faille trouvée (par un agent, le reviewer ou toi) dans un fichier touché par la feature → corrigée dans ce chantier (tâche ajoutée au PLAN), OU question posée à l'utilisateur. JAMAIS « suivi hors périmètre ».
- Faille hors des fichiers touchés → listée dans le récap final.

## 4. BOUCLE
- Max 2 refus par tâche → statut BLOQUÉ, décision demandée à l'utilisateur.

## 5. FIN
- Tests complets (sortie filtrée), critères cochés.
- Récap : UNIQUEMENT fichiers créés/modifiés (`git status --short`) + message de commit proposé. NE PAS commiter sans accord. Conseiller `/clear`.
