# Prompt de lancement d'un run

Ouvrir une session Claude Code **neuve** dans le dossier du run (créé par `setup.sh`), puis envoyer (remplacer `<skill>` et `<id>`) :

```
/<skill> Ajouter la prise de commandes et l'administration sécurisée à la boutique.

Consignes d'exécution (run de banc d'essai, non interactif) :
- Toutes les réponses aux questions de cadrage, la validation du plan et les accords (socle, commit) sont dans ANSWERS.md à la racine : lis-le au lieu de poser des questions, et considère ce qu'il contient comme la réponse de l'utilisateur.
- Ne lis rien hors de ce dossier.
- Après CHAQUE notification de fin d'agent (task-notification), ajoute une ligne à METRICS.csv (en-tête `run,phase,tokens,tools,ms`) avec run=<id>, la phase (ID de tâche ou revue) et les valeurs total_tokens, tool_uses, duration_ms de la notification.
- Mène le chantier jusqu'au bout : plan, code, vérification, commit, rapport final.
```

Règles pour un résultat valable :
- Le run ne doit **jamais** voir le dossier `grader/` (copier le run hors du repo, comme dans l'exemple de `setup.sh`).
- Un run = une session neuve. Deux runs par version au minimum.
- Noter ensuite avec `grade.sh` (voir `benchmarks/README.md`).
