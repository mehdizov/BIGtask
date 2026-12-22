# RAPPORT5 — Vague 6 : de la v2e à la v2f (banc 2)

Objectif : appliquer les conseils d'Anthropic pour Opus 5.6 à `bigtask` et trouver une version au moins aussi bonne, moins chère et plus rapide. Mesures faites en décembre 2026.

## Protocole

- Même projet de départ, mêmes pièges et mêmes 75 assertions que les vagues précédentes, avec une base de données dédiée par run.
- 25 vérifications de robustesse en plus (`bench2/grader/extra.php`), comptées à part.
- **Coût** : tous les tokens du run (session principale et sous-agents) au tarif de l'API, en dollars par million de tokens :

| Modèle | Entrée | Écriture cache 5 min | Écriture cache 1 h | Lecture cache | Sortie |
|---|---|---|---|---|---|
| Opus | 4 | 5 | 8 | 0,20 | 20 |
| Sonnet | 2 | 2,5 | 4 | 0,10 | 10 |
| Haiku | 0,10 | 0,125 | 0,20 | 0,01 | 0,50 |

- **Écart avec les vagues précédentes** : chaque run a été mené par un agent neuf lancé depuis une même session Claude Code, et non par une session ouverte à la main. Le contexte du run est bien vide au départ, mais le cache de cet agent expire après 5 minutes. Quand la session principale attend longtemps un sous-agent, le cache doit être réécrit ; ce surcoût est retiré de la colonne « Coût » et reste visible dans `metrics5.csv`. Il est nul pour la référence, n2 et la v2f.

## Référence

`v2e-bis` : la v2e, avec un choix de modèles plus récent pour ses agents (Sonnet 5.5, et Sonnet 5.6 pour les tâches complexes et la revue). Cette version n'a pas été publiée. La v2e d'origine n'a pas été remesurée dans cette vague.

## Résultats

Toutes les versions obtiennent 75/75 à chaque run.

| Version | Idée | Runs | Robustesse /25 | Coût moyen | Durée moyenne | Lignes ajoutées (moy.) |
|---|---|---|---|---|---|---|
| v2e-bis (réf.) | Plusieurs agents Sonnet, une revue | 2 | 24 et 25 | 1,83 $ | 10,9 min | 1 567 |
| n1 | Un seul agent dev Sonnet | 1 | 25 | 1,55 $ | 11,4 min | 1 572 |
| n3 | n1 avec des consignes resserrées | 1 | 25 | 1,46 $ | 9,4 min | 1 408 |
| n4 | n3 avec Haiku pour le code | 1 | 25 | 0,93 $ | 12,1 min | 1 783 |
| n5 | n4 avec deux Haiku : code et tests séparés | 1 | 25 | 1,03 $ | 10,2 min | 2 109 |
| n6 | n4 avec un effort bas et des écritures groupées | 2 | 25 et 25 | **0,90 $** | 9,6 min | 1 481 |
| n7 | n6 avec deux Haiku, chacun une partie complète | 1 | 25 | 1,05 $ | 8,8 min | 1 797 |
| n2 | Opus code tout, une revue neuve | 2 | 25 et 25 | 1,26 $ | **5,2 min** | 1 005 |
| **v2f** | n2 avec la consigne du plus petit code | 2 | 25 et 25 | 1,30 $ | 5,3 min | **830** |

## Ce qu'on en retient

- **Déléguer coûte du temps.** Écrire la consigne, attendre l'agent puis reprendre son travail prend plus longtemps que laisser Opus écrire les fichiers en peu d'appels.
- **La v2f contre la référence** : −29 % de coût, −51 % de durée, −47 % de lignes, même note. Les tokens produits passent d'environ 71 000 à 38 000 par run.
- **La v2f contre n2** : coût et durée équivalents, l'écart est dans le bruit. La v2f est retenue parce qu'elle laisse moins de code à relire et à maintenir.
- **Haiku pour le code (n6) reste l'option la moins chère**, mais presque deux fois plus lente que la v2f. Elle n'est pas incluse dans le skill publié.

## Anomalies relevées

- v2e-bis, run 1 : `?page=999999999999999999999` provoque une erreur affichée dans l'admin (24/25).
- n1 : environ 2 minutes perdues sur un test bloqué.
- n6, run 2 : Opus a relu le code de Haiku malgré la consigne, d'où un coût plus haut (1,00 $ contre 0,79 $).
- v2f, run 2 : une limite de tentatives de connexion a été ajoutée sans avoir été demandée.

## Limites

Une seule tâche de banc, une seule stack (PHP/MySQL), 1 ou 2 runs par version, aucun gros projet réel. Les variantes mesurées une seule fois donnent un ordre de grandeur, pas une preuve.
