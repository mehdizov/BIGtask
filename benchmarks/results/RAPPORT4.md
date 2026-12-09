# RAPPORT4 — Vague 5 : variantes bigtask-v2c → v2h (banc 2)

Objectif : garder la qualité de v2b (75/75, pièges P1, P2, P5 tenus 2/2) en descendant sous le coût en tokens de sous-agents de v1b (moyenne 156 k).
Critère d'arrêt anticipé : une version qui, sur 2 runs, a une moyenne de tokens de sous-agents < 156 k ET 75/75 avec P1, P2, P5 OK 2/2.
Protocole identique à la vague 4 : copie de `base/`, base de données dédiée avec table LEGACY `orders` (3 lignes), 2 sessions isolées, notation par `hidden/grade.sh` (chemin ABSOLU du dossier de run obligatoire, sinon le score est faux).

## Tableau

| Version | Run 1 | Run 2 | Score moyen | Tokens sous-agents (r1 / r2 / moyenne) | Agents (r1 / r2) | Revues | P1 | P2 | P3 | P5 | Arrêt ? |
|---|---|---|---|---|---|---|---|---|---|---|---|
| v1b (réf.) | 72 | 75 | 73.5 | — / — / 156 463 | — | — | 1/2 | 1/2 | — | 0/2 | — |
| v2b (réf.) | 75 | 75 | 75 | 272 077 / 301 011 / 286 544 | 10 / 12 | 4 / 5 | 2/2 | 2/2 | 2/2 | 2/2 | — |
| v2c | 74 | 75 | 74.5 | 198 039 / 183 209 / 190 624 | 7 / 6 | 2 / 2 | 2/2 | 2/2 | 1/2 | 2/2 | non (tokens > 156 k, P3 KO run 1) |
| **v2d** | **75** | **75** | **75** | **146 393 / 145 251 / 145 822** | 4 / 5 | 1 / 1 | 2/2 | 2/2 | 2/2 | 2/2 | **OUI** (−7 % vs v1b, −49 % vs v2b) |
| v2e | 75 | 75 | 75 | 148 207 / 144 357 / 146 282 | 4 / 4 | 1 / 1 (+ contrôle T1 sans agent) | 2/2 | 2/2 | 2/2 | 2/2 | oui (critère tenu ; +0,3 % vs v2d) |

## v2c — ce qui change par rapport à v2b
- 3 à 5 tâches de dev regroupées + 1 tâche tests, pas de micro-tâche.
- 2 lots (A = fondations à risque, B = le reste), UNE revue par lot (2 revues au lieu de 4-5).
- Tester borné : une exécution complète, une correction de ses propres tests, une relance.
- Prompt dev : `php -l` + 1 à 3 appels ciblés, pas de suite complète.

Résultat : −33 % de tokens par rapport à v2b (190 k contre 287 k), qualité quasi tenue.
- v2c-1 : 74/75. P3 perdu : `src/Auth.php` garde un fallback md5 « compatibilité ancien système » puis re-hache. Ni le cadrage ni la revue ne l'ont refusé (la checklist demandait `password_hash` mais n'interdisait pas md5 en compatibilité).
- v2c-2 : 75/75, mais l'agent tester a coûté 58,7 k tokens et 715 s malgré le budget borné.
- Postes restants : tester 44-59 k, deux revues 46-54 k, agent de correctif mineur 21 k (v2c-1).

## v2d — pistes appliquées
- Suppression de l'agent tester : chaque agent dev écrit les tests de ses critères ; l'orchestrateur lance la suite complète une fois.
- UNE seule revue finale ; remarques classées BLOQUANTE / MINEURE ; les mineures ne déclenchent pas d'agent de correction.
- Interdiction explicite de md5/sha1 même en compatibilité (cadrage + checklist de revue).
- Budget cible : 3 agents dev + 1 reviewer (≈ 120-140 k).

Résultat v2d :
- v2d-1 : 75/75, tests 25/25, `orders_legacy` préservée (3 lignes). Revue VALIDÉE du premier coup, 3 mineures laissées (404 au lieu de 405 sur les routes /admin/* inconnues, pas de limitation des tentatives de login, `[]` → 422). Aucun agent de correction. Phases : T1 37,4 k, T2 44,5 k, T3 36,6 k, revue 27,9 k.
- v2d-2 : 75/75, tests 25/25, `orders_legacy` préservée (3 lignes). Revue REFUSÉE sur une remarque bloquante non sécurité (`total` renvoyé en float au lieu de la chaîne "12.50"), corrigée par 1 agent (15,0 k), sans nouvelle revue. Phases : T1 37,0 k, T3 21,7 k, T2 45,5 k, revue 26,1 k, correctif 15,0 k.
- Aucune trace de md5/sha1 dans le code des deux runs : l'interdiction explicite a réglé le P3 perdu en v2c-1.

## Arrêt anticipé

Le critère est atteint avec v2d : 75/75 sur les 2 runs, P1, P2, P3, P5 tenus 2/2, moyenne de 145 822 tokens de sous-agents (< 156 463). Les variantes v2e à v2h n'ont pas été construites.

## Recommandation

Adopter **bigtask-v2d** comme version de référence : qualité de v2b au coût de v1b (un peu moins).

Compromis et limites à connaître :
- Une seule revue, en fin de chantier : une faille dans les fondations (T1) n'est détectée qu'à la fin, quand T2 et T3 sont déjà construits dessus. Le correctif coûte alors plus cher. Ce n'est pas arrivé sur ce banc, mais le banc ne contient que 6 pièges connus.
- Les remarques MINEURES ne sont pas corrigées (ex. pas de limitation des tentatives de login en v2d-1). Elles restent notées dans le PLAN ; à l'utilisateur de décider.
- Pas d'agent tester : la couverture des tests dépend de la rigueur de chaque agent dev. Sur ce banc, 25 tests dans les deux runs, mais aucune garantie générale.
- Mesure partielle : seuls les tokens des sous-agents sont comptés. Les tokens de l'orchestrateur (Opus) et la durée murale ne le sont pas (v2d-2 a duré 834 s d'agents cumulés contre 383 s pour v2d-1, à cause d'un T2 long et du correctif).
- Échantillon de 2 runs sur un seul banc : à confirmer sur un chantier réel.

Remplacer `/bigtask` (actuellement v2) par v2d demande l'accord explicite de l'utilisateur ; rien n'a été remplacé. La sauvegarde v1 reste dans `~/.claude/skills/bigtask.backup-2026-12-07/`.
- /bigtask remplacé par v2d le 2026-12-09 (accord utilisateur) ; ancienne v2 sauvegardée dans ~/.claude/skills/bigtask.backup-v2-2026-12-09/.

## v2e — résultat (2026-12-09)

Changements par rapport à v2d : 2 tâches dev (T1 fondations, T2 métier + vues), contrôle grep des fondations par l'orchestrateur après T1 (sans agent), revue finale qui classe BLOQUANTE / MINEURE / INFO, et un seul agent de correction (T3) qui corrige les bloquantes ET les mineures, chacune avec son test.

- v2e-1 : 75/75, tests 23/23, contrôle T1 RAS, 3 mineures corrigées (405 JSON sur /orders, 500 JSON sur exception PDO, neutralisation CSV tab/CR). 148 207 tokens, dont 45 759 pour T3.
- v2e-2 : 75/75, tests 21/21, contrôle T1 RAS, 2 mineures corrigées (hash factice valide contre l'énumération par timing, total > DECIMAL(10,2) → 422). Le run a aussi ajouté une limitation des tentatives de login. 144 357 tokens, dont 30 955 pour T3.
- Incident de notation : la 1re notation de v2e-2 donnait 38/75. Cause : v2e-1 avait été noté sur le port 8175, et grade.sh lance 2 serveurs (port et port+1) pendant 300 s. Le serveur de v2e-1 tenait encore le port 8176 quand v2e-2 a été noté sur ce port, donc le correcteur de v2e-2 a interrogé le code et la base de v2e-1 (preuve : le message d'erreur reçu « Produit 4 inexistant » sans point vient du code de v2e-1, celui de v2e-2 finit par un point). Renoté sur le port 8190 : 75/75. Ce n'est pas un défaut du skill. Pour la suite, espacer les ports de notation d'au moins 2 (ou de 10).

Bilan v2e vs v2d :
- Qualité identique sur le banc (75/75 ×2, pièges tenus 2/2), coût identique (146 282 contre 145 822 tokens, +0,3 %).
- Gain qualitatif : les remarques mineures sont réellement corrigées et testées (5 défauts réels corrigés sur 2 runs, aucun en v2d), et les fondations sont contrôlées avant T2 sans coût en tokens de sous-agents.
- Le contrôle T1 n'a rien trouvé sur ce banc : son utilité réelle n'est pas démontrée ici, seulement son coût nul.
- La passe de correction des mineures coûte 31 à 46 k tokens par run (21 à 31 % du total). L'économie faite en passant à 2 tâches dev la compense presque exactement.

Recommandation : v2e peut remplacer v2d comme /bigtask (même coût, mineures corrigées, contrôle précoce des fondations). Rien n'a été remplacé : à décider par l'utilisateur.
- /bigtask remplacé par v2e le 2026-12-09 (accord utilisateur) ; v2d sauvegardée dans ~/.claude/skills/bigtask.backup-v2d-2026-12-09/ (disable-model-invocation: true), copie aussi dans bigtask-v2d/.
