# Feuille de route

## v2e — stable (actuelle)

Cadrage groupé → `PLAN-<feature>.md` → 2 tâches dev (backend-dev, frontend-dev, Sonnet) → contrôle automatique des fondations par l'orchestrateur → revue finale → correction des remarques mineures → commit + rapport. ~146 k tokens, 75/75 sur le banc 2.

## v3 — orchestrer d'autres skills

Idée : `bigtask` reste le chef de chantier, mais **appelle des skills spécialisés** au moment où ils apportent le plus, au lieu de tout faire avec ses propres agents.

| Moment du chantier | Skill appelé (exemples) | Apport attendu |
|---|---|---|
| Cadrage d'une tâche avec UI | un design system (ex. style Apple / fluid) | Direction visuelle décidée dans le plan, pas improvisée par l'agent frontend |
| Après la tâche frontend | `unslop` | Retirer l'aspect « généré par IA » de l'interface |
| Autres domaines | ponytail et autres skills de la communauté | Expertise ciblée sans gonfler les prompts des agents |

Contraintes non négociables pour la v3 (ce qui fait la valeur de la v2e) :

1. **Efficacité du code** : le banc 2 doit rester à 75/75.
2. **Rétention des erreurs** : rules, hooks, contrôle des fondations et revue finale restent en place ; un skill appelé ne contourne jamais les garde-fous.
3. **Économie de tokens** : un skill n'est chargé que si le plan le demande (ex. une tâche marquée `ui`). Objectif : pas plus de +15 % de tokens quand aucun skill externe n'est utile.

Étapes envisagées :

- [ ] Champ `skills:` par tâche dans `PLAN-template.md` (l'orchestrateur décide, l'agent exécute).
- [ ] Passage de relais documenté : ce que le skill reçoit (fichiers, contraintes) et ce qu'il rend.
- [ ] Banc 3 avec une vraie partie UI, noté aussi sur le rendu (captures + grille).
- [ ] Rules et hooks pour d'autres stacks (Node/TypeScript, Python, Laravel).

Les idées et bancs proposés par la communauté décideront de l'ordre.
