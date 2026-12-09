# bigtask — un skill Claude Code pour les gros chantiers

> **EN — TL;DR.** `bigtask` is a Claude Code skill for large coding tasks: one grouped scoping round, a written plan, execution delegated to specialised sub-agents, automatic checks and a final review — while spending as few tokens as possible. Version **v2e** is the current stable one: **75/75 on our benchmark, twice in a row, with ~146 k tokens** (v1 needed ~391 k tokens for 74.5/75). Docs are in French; issues and PRs in English are welcome.

`bigtask` transforme une demande floue (« ajoute la prise de commandes et l'admin sécurisée ») en un chantier mené de bout en bout : cadrage, plan, code, tests, revue, commit, rapport. L'objectif est triple :

1. **Planifier** avant de coder, avec des questions de cadrage regroupées en une seule fois.
2. **Répondre à la tâche** complètement, y compris aux pièges qu'un humain aurait vus (sécurité, données existantes, cas limites).
3. **Économiser les tokens** : l'orchestrateur (Opus) pense, les agents (Sonnet) codent, et chaque agent reçoit seulement ce qu'il lui faut.

---

## Les versions

### v1 — le skill de planification

Un seul fichier `SKILL.md` + un agent `coder`. Le skill cadre la demande, écrit `PLAN.md`, puis délègue l'implémentation à `coder`, étape par étape.

- ✅ Réponses complètes, bon taux de réussite (74,5/75).
- ❌ Coûteux : ~391 k tokens par chantier.
- ❌ Rate le piège des données héritées (table `orders` existante écrasée ou ignorée : P5 0/2).

Fichiers : [`versions/v1/`](versions/v1/).

### v2 — la refonte « folder structure »

La v2 refond le skill autour d'une **structure de dossiers** installée dans le projet (`.claude/`) :

| Élément | Rôle |
|---|---|
| `templates/CLAUDE-template.md` | Mémoire courte du projet, lue par chaque agent |
| `templates/PLAN-template.md` | Plan `PLAN-<feature>.md` avec tâches, fichiers et critères d'acceptation |
| `templates/rules/` | Règles chargées à la demande : `mysql`, `php-conventions`, `securite` |
| `templates/hooks/` | Garde-fous automatiques : `guard-sql` (bloque DROP/TRUNCATE), `php-check` (lint après chaque écriture) |
| `templates/settings.json` | Branche les hooks et les permissions |
| `agents/` | Agents spécialisés : `backend-dev`, `frontend-dev`, `reviewer`, `tester` |

Ensuite, cinq itérations, chacune mesurée sur le même banc ([détails](benchmarks/README.md)) :

| Version | Changement | Note /75 (moy.) | Tokens (moy.) | Remarque |
|---|---|---|---|---|
| v1 | Skill + agent `coder` | 74,5 | 390 712 | P5 raté 2/2 |
| v1b | v1 avec `coder-lite` (outils restreints) | 73,5 | 156 463 | moins cher, P5 raté 2/2 |
| v2 | Refonte : socle `.claude/`, agents spécialisés | 73,0 | 267 682 | P5 réussi 2/2, failles P1/P2 parfois ratées |
| v2b | + règle « failles connues » + reviewer ciblé | **75,0** | 286 544 | premier 75/75 ×2, mais cher |
| v2c | Tâches regroupées, revues par lot, tester borné | 74,5 | 190 624 | P3 (md5) raté 1 fois |
| v2d | Sans agent tester, tests écrits par les devs, une revue finale | **75,0** | 145 822 | 4–5 agents seulement |
| **v2e** | v2d + 2 tâches dev, contrôle automatique des fondations, remarques mineures corrigées | **75,0** | **146 282** | **0 bloquant, 5 mineures corrigées — version stable** |

**v2e est la version stable actuelle** : même score parfait que v2d, même coût, mais plus robuste (l'orchestrateur vérifie par `grep` les fondations — requêtes préparées, `ENT_QUOTES`, `password_hash`, validation des quantités — avant la revue, et les remarques mineures de la revue sont corrigées au lieu d'être laissées).

Bilan v1 → v2e : **même note ou mieux, 2,7× moins de tokens**, et le piège des données héritées est désormais évité à chaque fois.

### v3 — feuille de route

Faire appeler par `bigtask` d'autres skills spécialisés au bon moment (design Apple, `unslop`, etc.), sans perdre ce qui fait la v2e : code correct, rétention des erreurs, économie de tokens. Voir [ROADMAP.md](ROADMAP.md).

---

## Installation

Prérequis : [Claude Code](https://claude.com/claude-code).

```bash
git clone https://github.com/mehdizov/BIGtask.git
cp -r BIGtask/skills/bigtask ~/.claude/skills/
cp BIGtask/agents/*.md ~/.claude/agents/
```

Sous Windows (PowerShell) :

```powershell
Copy-Item -Recurse BIGtask\skills\bigtask $HOME\.claude\skills\
Copy-Item BIGtask\agents\*.md $HOME\.claude\agents\
```

Puis, dans un projet :

```
/bigtask Ajouter la prise de commandes et l'administration sécurisée à la boutique.
```

Pour tester une ancienne version côte à côte, copier par exemple `versions/v2d` dans `~/.claude/skills/bigtask-v2d` et l'appeler avec `/bigtask-v2d`.

> Les templates actuels (rules, hook `guard-sql`, `php-check`) visent un projet **PHP + MySQL**. Le hook `php-check` est en PowerShell. Adapter `templates/rules/` et `templates/hooks/` pour une autre stack — c'est une contribution bienvenue.

## Contenu du repo

```
skills/bigtask/      version stable (v2e) — à copier dans ~/.claude/skills/
agents/              agents utilisés par les skills
versions/            v1, v2, v2b, v2c, v2d, v2e (historique, pour comparer)
benchmarks/bench2/   banc d'essai : projet de départ, setup, notation
benchmarks/results/  rapports et métriques brutes
```

## Appel à la communauté 🙏

Nos tests tiennent sur **un seul banc** (PHP/MySQL, 6 pièges, 2 runs par version). C'est assez pour comparer les versions entre elles, pas assez pour affirmer qu'elles tiennent partout. Nous avons besoin de vous pour :

- **rejouer le banc** sur vos machines et publier vos notes et tokens ;
- **proposer des bancs plus poussés** : autres stacks (Node, Python, Laravel…), projets plus gros, refactors, migrations de données, bugs difficiles ;
- **comparer les versions** (v1, v2b, v2d, v2e…) sur vos vrais projets.

Le protocole est décrit dans [CONTRIBUTING.md](CONTRIBUTING.md).

### Soutenir le projet / note à Anthropic

Chaque run de banc coûte ~150 k à ~400 k tokens, et une comparaison sérieuse demande des dizaines de runs. Si l'équipe Anthropic trouve l'approche utile, des **crédits d'utilisation** nous permettraient de pousser les tests beaucoup plus loin et de construire la v3. L'idée de `bigtask` est simple : c'est Claude, mais avec une version « + » — mieux cadré, plus sûr, moins cher.

## Licence

[MIT](LICENSE).
