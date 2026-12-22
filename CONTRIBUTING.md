# Contribuer

Le plus utile aujourd'hui : **des tests**. Toute mesure honnête, même défavorable, nous intéresse.

## 1. Rejouer le banc 2

Suivre [benchmarks/README.md](benchmarks/README.md#rejouer-le-banc). Règles pour que vos résultats soient comparables :

- **Une session Claude Code neuve par run**, ouverte dans le dossier du run.
- Le run ne doit **jamais** voir `benchmarks/bench2/grader/` (préparer le run hors du repo).
- Au moins **2 runs par version**.
- Notation avec des ports espacés d'au moins 2 entre deux notations.
- Ouvrir une issue « Résultats » avec : version, modèle(s), note /75, coût ou tokens (session principale et sous-agents séparés), durée, OS, et toute anomalie.

## 2. Proposer un banc plus poussé

Un banc = un projet de départ + une demande + des réponses d'utilisateur simulé + des pièges + un script de notation automatique. S'inspirer de `benchmarks/bench2/`. Idées recherchées :

- autres stacks (Node/TypeScript, Python, Laravel, Go…) ;
- projets plus gros (plusieurs milliers de lignes) ;
- refactor, migration de données, bug difficile à reproduire ;
- tâche avec UI notée sur le rendu.

## 3. Améliorer le skill

- Une variante = un dossier `versions/v2x/` avec `name: bigtask-v2x` dans le frontmatter.
- Joindre les résultats sur au moins un banc (2 runs) dans la PR.
- Une variante ne remplace `skills/bigtask/` que si elle fait au moins aussi bien en note **et** en coût total (session principale comprise).

## Règles de sécurité des bancs

- Bases dédiées uniquement (préfixe `b2_` ou équivalent) : la notation modifie la base.
- Jamais de `DROP`/`TRUNCATE` sur une base qui n'est pas un banc.
- Ne jamais committer de `.env`, mot de passe ou chemin personnel.
