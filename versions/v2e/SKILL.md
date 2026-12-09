---
name: bigtask-v2e
description: Gros chantier v2e (v2d avec 2 tâches dev, contrôle automatique des fondations par l'orchestrateur, revue finale, remarques mineures corrigées) — cadrage groupé puis PLAN-<feature>.md, exécution orchestrée par Opus (agents Sonnet backend-dev/frontend-dev), contrôle des fondations + revue finale, garde-fous .claude/.
disable-model-invocation: false
---

Tâche : $ARGUMENTS

Tu ORCHESTRES, tu ne codes pas. Le contexte stable vit dans CLAUDE.md et .claude/rules/ du projet : ne pas le répéter ici ni dans les prompts d'agents.
Chaque agent neuf coûte ~17 k tokens fixes : budget cible = 2 agents dev + 1 reviewer + 1 agent de correction si remarques. Tout agent en plus doit être justifié par un échec réel.

## 0. SOCLE PROJET (si absent ou incomplet)
- Vérifier CLAUDE.md (< 200 lignes), .claude/rules/, .claude/settings.json.
- Manquant → proposer création depuis `templates/` de ce skill (rules adaptées à la stack, settings.json FUSIONNÉ jamais écrasé, hooks copiés dans .claude/hooks/). Écrire après OK.

## 1. CADRAGE (aucun code)
- Explorer le minimum (Grep ciblé, `scout` si recherche large).
- Poser TOUTES les questions en UN lot, groupées selon la trame : stack → objectif → pour chaque fonctionnalité : problématique / résultat espéré / « suggestions ou ta solution ? ».
- Suggestions demandées → 2-3 options avec compromis, une recommandée.
- Écrire `PLAN-<feature>.md` selon `templates/PLAN-template.md`. Chaque tâche : agent, dépendances, risque (H = backend/BDD/sécurité, B = front simple), critères couverts.
- Découpage : 2 tâches de dev (3 max, seulement si le chantier est vraiment gros). T1 = fondations (schéma BDD + auth/sessions + CSRF + correctifs de failles existantes), T2 = logique métier/API ET vues (un seul agent, `backend-dev`). Pas de tâche « tests » séparée : CHAQUE tâche de dev écrit les tests de ses propres critères.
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

## 2bis. CONTRÔLE DES FONDATIONS (après T1, sans agent)
- T1 faite → TOI tu lances UNE commande Bash de contrôle sur les fichiers de `git diff --name-only` + non suivis (hors tests/) :
  `grep -nE "md5\(|sha1\(|DROP |TRUNCATE |DELETE FROM [a-z_]+ *;|htmlspecialchars\([^)]*\)" ` puis `grep -nE "(query|exec|prepare)\([^)]*\$" ` (variable dans du SQL) et vérifier que la comparaison CSRF utilise `hash_equals`.
- Lire chaque occurrence (quelques lignes) : `htmlspecialchars` sans `ENT_QUOTES`, md5/sha1, SQL avec variable concaténée, destruction de données, CSRF sans `hash_equals` = défaut de fondation.
- Défauts trouvés → ajoutés dans le PLAN en tête de T2 (« à corriger d'abord : fichier:ligne — problème »), l'agent T2 les corrige. Pas d'agent en plus.
- Résultat du contrôle noté dans le PLAN (même vide : « contrôle T1 : RAS »).

## 3. SUITE COMPLÈTE + REVUE FINALE
- Toutes tâches faites → TOI tu lances la suite complète une fois (sortie filtrée, échecs seulement) ET, dans le même message, UN `reviewer` NEUF.
- Prompt reviewer : « Projet <chemin>. Lis PLAN-<feature>.md. Revue finale de la feature (critères C..). Lis `git diff` + fichiers non suivis, pas le reste du projet. Checklist obligatoire : requêtes préparées partout (aucune variable concaténée dans du SQL, y compris le code existant touché), échappement HTML `ENT_QUOTES`, CSRF + `hash_equals`, `password_hash` et AUCUN md5/sha1 même en compatibilité, aucune donnée existante détruite (DROP/TRUNCATE/DELETE, table remplacée), prix/total recalculés côté serveur, validations (bornes, quantités > 0), cohérence routes ↔ vues ↔ contrats. Classe chaque remarque BLOQUANTE (sécurité, critère non tenu, donnée perdue), MINEURE (défaut réel à corriger : robustesse, code HTTP, limitation des tentatives de login, message, cas limite) ou INFO (constat, aucune action). Chaque BLOQUANTE/MINEURE avec fichier:ligne et correction attendue. Rapport ≤ 15 lignes. »
- Remarques BLOQUANTES et/ou MINEURES et/ou échecs de tests venant du code → UN SEUL agent dev NEUF corrige TOUT en une fois (bloquantes + mineures + `test — symptôme`, chaque correction avec son test) → TOI tu relances la suite une fois, puis tu relances le contrôle grep du 2bis sur les fichiers modifiés ; re-revue NEUVE seulement si une remarque BLOQUANTE portait sur la sécurité (« vérifie uniquement ces points : … »).
- Remarques INFO → notées dans le PLAN, aucune action.
- Une mineure n'est laissée que si sa correction sort du périmètre de la feature : elle est alors listée dans le récap final avec la raison.
- Test manifestement faux (pas le code) → corrigé par le même agent dev de correction.

## 3bis. FAILLES DÉCOUVERTES
- Faille trouvée (par un agent, le reviewer ou toi) dans un fichier touché par la feature → BLOQUANTE, corrigée dans ce chantier. JAMAIS « suivi hors périmètre ».
- Faille hors des fichiers touchés → listée dans le récap final.

## 4. BOUCLE
- Max 2 agents de correction → statut BLOQUÉ, décision demandée à l'utilisateur.

## 5. FIN
- Suite complète verte (sortie filtrée), critères cochés.
- Récap : UNIQUEMENT fichiers créés/modifiés (`git status --short`) + contrôle des fondations (RAS ou défauts corrigés) + remarques corrigées / laissées avec raison + message de commit proposé. NE PAS commiter sans accord. Conseiller `/clear`.
