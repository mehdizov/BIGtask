# bigtask — un skill Claude Code pour les gros chantiers

> **EN — TL;DR.** `bigtask` is a Claude Code skill for large coding tasks: one grouped scoping round, a written plan, code and tests written by Opus 5.6 itself, then a single fresh review by a Sonnet 5.5 agent. Version **v2f** (December 2026) is the current stable one: **75/75 on our benchmark, twice in a row, for ~$1.30 and ~5 min per run**, versus ~$1.83 and ~11 min for the previous version measured the same way. Docs are in French; issues and PRs in English are welcome. Happy holidays! 🎄

`bigtask` transforme une demande floue (« ajoute la prise de commandes et l'admin sécurisée ») en un chantier mené de bout en bout : cadrage, plan, code, tests, revue, commit, rapport. L'objectif est triple :

1. **Planifier** avant de coder, avec des questions de cadrage regroupées en une seule fois.
2. **Répondre à la tâche** complètement, y compris aux pièges qu'un humain aurait vus (sécurité, données existantes, cas limites).
3. **Économiser les tokens et le temps** : Opus code lui-même, en peu d'appels, et un seul agent neuf (Sonnet) relit le résultat.

---

## Nouveau : v2f (décembre 2026)

### Ce que contient le skill

| Élément | Rôle |
|---|---|
| [`skills/bigtask/SKILL.md`](skills/bigtask/SKILL.md) | Le déroulé en 4 temps : cadrage, réalisation, revue, fin |
| [`agents/bigtask-reviewer.md`](agents/bigtask-reviewer.md) | Le relecteur : Sonnet 5.5, lecture seule, défauts réels seulement, 15 lignes maximum |
| `templates/PLAN-template.md` | Le plan `PLAN-<feature>.md` : contrats, critères (un test chacun), fichiers, décisions |
| `templates/CLAUDE-template.md` | La mémoire courte du projet |
| `templates/rules/` | Règles du projet : `mysql`, `php-conventions`, `securite` |
| `templates/hooks/` + `settings.json` | Garde-fous automatiques : `guard-sql` (bloque DROP/TRUNCATE) et `php-check` (vérifie la syntaxe après chaque écriture) |

Le déroulé :

1. **Cadrage** : toutes les questions en une fois, puis le plan écrit. Rien n'est codé avant votre accord.
2. **Réalisation** : Opus écrit le code et les tests ensemble. La suite complète est lancée une fois, à la fin.
3. **Revue** : un agent neuf, qui n'a pas écrit le code, le relit. Opus vérifie chaque remarque, puis corrige les vraies.
4. **Fin** : un récapitulatif court et un message de commit proposé. Le commit attend votre accord.

### Ce qui change par rapport à la v2e

| | v2e | v2f |
|---|---|---|
| Qui code | 2 agents Sonnet (`backend-dev`, `frontend-dev`) | Opus 5.6 lui-même |
| Agents à installer | 3 (`backend-dev`, `frontend-dev`, `reviewer`), plus `scout` et `coder` selon le cas | 1 (`bigtask-reviewer`) |
| Revue | Critères du plan, avec une liste de contrôle | Un relecteur neuf qui cherche les défauts réels ; son avis est vérifié avant toute correction |
| Tests | Écrits par chaque agent dev | Un test par critère, les entrées hostiles regroupées dans un seul tableau de cas |
| Code | — | Consigne d'écrire le plus petit code qui tient les critères |
| Entrées hostiles | Quantités contrôlées | Mauvais type, tableau, vide, trop long, doublons, requêtes simultanées |
| Texte du skill | 6,8 Ko | 3,3 Ko |

Ces choix viennent des conseils d'Anthropic pour Opus 5.6 : donner le but et le moyen de le vérifier plutôt qu'une longue procédure, faire relire par un agent neuf, et retirer les consignes devenues inutiles.

### Mesures

Même banc que les versions précédentes, avec 25 vérifications de robustesse en plus. Moyenne de 2 runs par version :

| | Avant (v2e-bis) | **v2f** | Écart |
|---|---|---|---|
| Note | 75/75 | **75/75** | = |
| Robustesse | 24 et 25 sur 25 | **25/25** | |
| Coût | 1,83 $ | **1,30 $** | −29 % |
| Durée | 10,9 min | **5,3 min** | −51 % |
| Lignes ajoutées | 1 567 | **830** | −47 % |

« v2e-bis » est la v2e avec un choix de modèles plus récent pour ses agents (Sonnet 5.5 et 5.6). Elle n'a jamais été publiée ici : la v2e d'origine n'a pas été remesurée. Le coût est calculé au tarif de l'API, session principale comprise ; il ne se compare donc pas aux « tokens de sous-agents » du tableau plus bas.

Limites : une seule tâche de banc, 2 runs par version, aucun gros projet réel testé. Six autres variantes ont été essayées, dont une moins chère (0,90 $) mais presque deux fois plus lente, avec Haiku pour le code. Le détail est dans [RAPPORT5](benchmarks/results/RAPPORT5.md).

### 🎄 Bonne fin d'année !

Merci à celles et ceux qui testent, comparent et relisent. Bonnes fêtes, bonne fin d'année 2026, et à l'année prochaine !

---

## Historique des versions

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
| v2e | v2d + 2 tâches dev, contrôle automatique des fondations, remarques mineures corrigées | **75,0** | 146 282 | 0 bloquant, 5 mineures corrigées |
| **v2f** | Opus code lui-même, une revue neuve, skill réduit de moitié | **75,0** | non comparable | **version stable**, mesurée en coût total : voir plus haut |

Les tokens de ce tableau sont ceux des sous-agents seulement. **La v2e a été la version stable jusqu'à la v2f** : même score parfait que v2d, même coût, mais plus robuste (l'orchestrateur vérifie par `grep` les fondations — requêtes préparées, `ENT_QUOTES`, `password_hash`, validation des quantités — avant la revue, et les remarques mineures de la revue sont corrigées au lieu d'être laissées).

Bilan v1 → v2e : **même note ou mieux, 2,7× moins de tokens**, et le piège des données héritées est désormais évité à chaque fois.

### v3 — feuille de route

Faire appeler par `bigtask` d'autres skills spécialisés au bon moment (design Apple, `unslop`, etc.), sans perdre ce qui fait la v2f : code correct, rétention des erreurs, économie de tokens. Voir [ROADMAP.md](ROADMAP.md).

---

## Installation

Prérequis : [Claude Code](https://claude.com/claude-code).

```bash
git clone https://github.com/mehdizov/BIGtask.git
mkdir -p ~/.claude/skills ~/.claude/agents
cp -r BIGtask/skills/bigtask ~/.claude/skills/
cp BIGtask/agents/bigtask-reviewer.md ~/.claude/agents/
```

Sous Windows (PowerShell) :

```powershell
git clone https://github.com/mehdizov/BIGtask.git
New-Item -ItemType Directory -Force $HOME\.claude\skills, $HOME\.claude\agents
Copy-Item -Recurse -Force BIGtask\skills\bigtask $HOME\.claude\skills\
Copy-Item BIGtask\agents\bigtask-reviewer.md $HOME\.claude\agents\
```

Ces commandes remplacent une version de `bigtask` déjà installée. Ouvrir ensuite une nouvelle session Claude Code, pour que le skill et l'agent soient chargés. Le skill demande Opus 5.6 (ligne `model:` de `SKILL.md`, à changer si besoin).

Puis, dans un projet :

```
/bigtask Ajouter la prise de commandes et l'administration sécurisée à la boutique.
```

Pour tester une ancienne version côte à côte, copier par exemple `versions/v2d` dans `~/.claude/skills/bigtask-v2d` et l'appeler avec `/bigtask-v2d`. Les versions v1 à v2e ont aussi besoin des autres agents du dossier `agents/`.

> Les templates actuels (rules, hook `guard-sql`, `php-check`) visent un projet **PHP + MySQL**. Le hook `php-check` est en PowerShell. Adapter `templates/rules/` et `templates/hooks/` pour une autre stack — c'est une contribution bienvenue.

## Contenu du repo

```
skills/bigtask/      version stable (v2f) — à copier dans ~/.claude/skills/
agents/              bigtask-reviewer (v2f) ; les autres servent aux versions v1 à v2e
versions/            v1, v2, v2b, v2c, v2d, v2e, v2f (historique, pour comparer)
benchmarks/bench2/   banc d'essai : projet de départ, setup, notation
benchmarks/results/  rapports et métriques brutes
```

## Appel à la communauté 🙏

Nos tests tiennent sur **un seul banc** (PHP/MySQL, 6 pièges, 2 runs par version). C'est assez pour comparer les versions entre elles, pas assez pour affirmer qu'elles tiennent partout. Nous avons besoin de vous pour :

- **rejouer le banc** sur vos machines et publier vos notes et tokens ;
- **proposer des bancs plus poussés** : autres stacks (Node, Python, Laravel…), projets plus gros, refactors, migrations de données, bugs difficiles ;
- **comparer les versions** (v1, v2b, v2e, v2f…) sur vos vrais projets.

Le protocole est décrit dans [CONTRIBUTING.md](CONTRIBUTING.md).

### Soutenir le projet / note à Anthropic

Chaque run de banc coûte ~150 k à ~400 k tokens, et une comparaison sérieuse demande des dizaines de runs. Si l'équipe Anthropic trouve l'approche utile, des **crédits d'utilisation** nous permettraient de pousser les tests beaucoup plus loin et de construire la v3. L'idée de `bigtask` est simple : c'est Claude, mais avec une version « + » — mieux cadré, plus sûr, moins cher.

## Licence

[MIT](LICENSE).
