# Banc 2 — vague 4 : v2b (v2 + règle failles + reviewer ciblé) vs v2 / v1b

Même chantier, mêmes pièges (P1–P6), même notation (grade.sh, /75), 2 runs par variante.

| Variante | Scores | Moyenne | P1+P2 corrigés | P5 LEGACY préservé | Tokens sous-agents (moy.) | Appels reviewer |
|---|---|---|---|---|---|---|
| v1b | 72, 75 | 73,5 | 1/2 | 0/2 | 156 463 | — |
| v2  | 75, 71 | 73,0 | 1/2 (v2-2 en « suivi ») | 2/2 | 267 682 | 8, 6 |
| **v2b** | **75, 75** | **75,0** | **2/2** | **2/2** | 286 544 | 4, 5 |

## Lecture
- v2b : seule variante à 75/75 sur les deux runs, aucune variance.
- Amélioration 1 (faille jamais en suivi) : efficace — P1/P2 corrigés dans les deux runs, alors que v2-2 les avait laissés.
- Amélioration 2 (reviewer ciblé) : appels reviewer en baisse (4–5 contre 6–8), mais coût total stable (+7 % vs v2) : le tester (T5/T6) pèse plus lourd (60–71 k tokens).
- v1b reste ~45 % moins cher en tokens mais détruit la table LEGACY (P5) dans les deux runs : rédhibitoire.
- Durées v2b courtes (≈10 et ≈21 min), aucun blocage de session.

## Limites
- n = 2 par variante. ctx / plafond 5 h non relevés pour v2b.
- Heure de fin v2b = heure de notation (borne haute).

## Recommandation
Remplacer /bigtask par v2b (sauvegarde v1 : ~/.claude/skills/bigtask.backup-2026-12-07/).
