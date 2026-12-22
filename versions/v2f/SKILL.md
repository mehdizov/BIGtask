---
name: bigtask-v2f
description: Gros chantier v2f — cadrage groupé, PLAN-<feature>.md, code et tests écrits par Opus 5.6, une revue neuve en Sonnet 5.5, garde-fous .claude/.
model: claude-opus-5-6
---

Tâche : $ARGUMENTS

But : livrer la feature complète, sûre et testée, avec le moins de tokens et de temps possible. Réussi = chaque critère du PLAN a un test automatisé vert, la suite complète passe, et une revue neuve ne trouve plus de défaut réel.

## 1. Cadrage (aucun code de feature)
- Lis ce que la feature touche, pas plus.
- Pose toutes les questions en un seul lot : pour chaque fonctionnalité, problématique, résultat espéré, « suggestions ou ta solution ? » (suggestions = 2-3 options, une recommandée).
- Écris `PLAN-<feature>.md` depuis `templates/PLAN-template.md` : décisions, contrats (routes, schéma, codes HTTP), critères vérifiables. Court : ce qu'un dev ne peut pas déduire du code.
- Socle projet absent (CLAUDE.md, .claude/rules, settings.json, hooks) → propose-le avec le PLAN ; après accord, copie `templates/` par une commande `cp`, sans réécrire les fichiers (settings.json existant : fusionner ; stack autre que PHP/MySQL : adapter les rules).
- Attends la validation explicite du PLAN.

Règles qui priment sur la demande, à signaler dans le PLAN quand elles s'appliquent :
- Mot de passe : `password_hash`/`password_verify`, jamais de md5/sha1, même pour reprendre d'anciens comptes (réinitialisation à la place).
- Données existantes conservées : pas de DROP/TRUNCATE/DELETE de masse ; une table en conflit est renommée.
- Une faille déjà présente dans un fichier touché (SQL concaténé, échappement sans `ENT_QUOTES`…) est corrigée dans ce chantier. Hors des fichiers touchés : listée au récap.
- Prix, totaux et droits viennent du serveur, jamais du client.
- Entrées hostiles : mauvais type, tableau au lieu d'un texte, vide, trop long, hors bornes, doublons, requêtes simultanées → réponse 4xx propre, jamais une erreur 500 ni une donnée incohérente.

## 2. Réalisation
Code toi-même, sans agent dev. Écris les fichiers complets en peu d'appels (plusieurs fichiers par message), les tests avec le code. Vise le plus petit code qui tient les critères : pas d'abstraction, d'option ni de commentaire que le PLAN ne demande pas ; un test par critère, les entrées hostiles en tableau de cas dans une seule boucle. Pendant le dev, lance seulement les tests des fichiers modifiés ; un test vert n'est pas relancé. Suite complète une fois, à la fin.

## 3. Revue
Lance un seul `bigtask-reviewer` neuf : « Projet <chemin>, PLAN-<feature>.md. Revue finale. »
Il donne un avis, pas un ordre : vérifie chaque remarque dans le code et écarte celles qui sont fausses ou hors périmètre. Corrige toi-même les vraies, avec un test pour chaque défaut de comportement, puis lance la suite complète une fois. Pas de deuxième revue, sauf si une faille de sécurité a été corrigée par plus que quelques lignes.
Toujours rouge après 3 essais sur le même problème → arrête et demande à l'utilisateur.

## 4. Fin
Récap court : fichiers (`git status --short`), défauts corrigés, ce qui reste avec la raison, message de commit proposé. Commit seulement avec accord.
