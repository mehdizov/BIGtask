---
name: bigtask
description: Pipeline gros chantier — brief Opus, code par agent coder (Sonnet), vérif, boucle bornée.
disable-model-invocation: false
---

Tâche : $ARGUMENTS

## 1. BRIEF (toi, modèle principal)
- Si specs floues : poser TOUTES les questions en un seul lot, groupées, puis attendre.
- Explorer le minimum (Grep + lectures ciblées, ou agent `scout` pour une recherche large).
- Écrire `PLAN.md` à la racine du projet, en langage complet et précis :
  - Objectif (2-3 lignes)
  - Fichiers à créer/modifier
  - Étapes numérotées, chacune testable
  - Critères d'acceptation (cases à cocher)
  - Commandes de test exactes (mode silencieux)
- Si le projet a des tests : écrire les tests qui doivent échouer avant le code (TDD).
- Montrer le plan en 5 lignes à l'utilisateur et attendre son OK avant l'étape 2.

## 2. CODE (un agent neuf par étape — évite la saturation de contexte)
- Toujours via l'outil Agent (subagent_type `coder`), jamais via une nouvelle session : un subagent rend la main seul, une session peut rester bloquée.
- Pour chaque étape N de PLAN.md, dans l'ordre, lancer un `coder` NEUF avec : "Lis PLAN.md. Implémente UNIQUEMENT l'étape N. Coche-la dans PLAN.md, commit, rends le rapport."
- Ne jamais reprendre un coder précédent (pas de SendMessage) : chaque étape repart d'un contexte vide, PLAN.md porte l'état.
- Étape trop grosse pour un seul agent → la découper en N.a, N.b dans PLAN.md avant de lancer.
- Ne pas relire les fichiers qu'il a modifiés.

## 3. VÉRIF
- Lancer les tests de PLAN.md (sortie filtrée, échecs seulement).
- Lire `git diff --stat`, puis le diff seulement des fichiers suspects.
- UI : navigateur avec `get_page_text`/`read_page`, screenshot seulement si problème visuel.
- Échec → écrire `BUGS.md` : par bug `fichier:ligne`, repro, attendu/obtenu, piste de fix. Relancer un `coder` NEUF avec "Corrige BUGS.md" (un bug par agent si la liste est longue).

## 4. BOUCLE
- Max 2 allers-retours coder ↔ vérif. Au-delà : corriger toi-même.

## 5. FIN
- Cocher les critères dans PLAN.md, supprimer BUGS.md, commit final.
- Rapport à l'utilisateur : fait / non vérifié / reste à faire. Conseiller `/clear` avant la tâche suivante.
