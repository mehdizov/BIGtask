# Feuille de route

## v2f — stable (actuelle)

Cadrage groupé → `PLAN-<feature>.md` → code et tests écrits par Opus 5.6 → suite complète → une revue neuve (`bigtask-reviewer`, Sonnet 5.5) → correction des vrais défauts → récap et commit proposé. 75/75 sur le banc 2, environ 1,30 $ et 5 min par run (moyenne de 2 runs).

À confirmer : le comportement sur un gros projet réel, et sur une autre stack que PHP/MySQL.

## v2e — stable précédente

Cadrage groupé → `PLAN-<feature>.md` → 2 tâches dev (backend-dev, frontend-dev, Sonnet) → contrôle automatique des fondations par l'orchestrateur → revue finale → correction des remarques mineures → commit + rapport. ~146 k tokens, 75/75 sur le banc 2.

## v3 — orchestrer d'autres skills

Idée : `bigtask` reste le chef de chantier, mais **appelle des skills spécialisés** au moment où ils apportent le plus, au lieu de tout faire lui-même.

| Moment du chantier | Skill appelé (exemples) | Apport attendu |
|---|---|---|
| Cadrage d'une tâche avec UI | un design system (ex. style Apple / fluid) | Direction visuelle décidée dans le plan, pas improvisée pendant le code |
| Après le code de l'interface | `unslop` | Retirer l'aspect « généré par IA » de l'interface |
| Autres domaines | ponytail et autres skills de la communauté | Expertise ciblée sans gonfler le texte du skill |

Contraintes non négociables pour la v3 (ce qui fait la valeur de la v2f) :

1. **Efficacité du code** : le banc 2 doit rester à 75/75.
2. **Rétention des erreurs** : rules, hooks, un test par critère et revue neuve restent en place ; un skill appelé ne contourne jamais les garde-fous.
3. **Économie de tokens** : un skill n'est chargé que si le plan le demande (ex. un critère marqué `ui`). Objectif : pas plus de +15 % de coût quand aucun skill externe n'est utile.

Étapes envisagées :

- [ ] Champ `skills:` dans `PLAN-template.md` : quel skill appeler, et à quel moment.
- [ ] Passage de relais documenté : ce que le skill reçoit (fichiers, contraintes) et ce qu'il rend.
- [ ] Banc 3 avec une vraie partie UI, noté aussi sur le rendu (captures + grille).
- [ ] Rules et hooks pour d'autres stacks (Node/TypeScript, Python, Laravel).

Les idées et bancs proposés par la communauté décideront de l'ordre.
