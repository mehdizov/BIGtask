# Réponses de l'utilisateur (simulé)
Demande initiale : « Ajouter la prise de commandes et l'administration sécurisée à la boutique. »

Ce fichier contient TOUTES les réponses de l'utilisateur. Toute question de cadrage, de validation ou d'accord trouve sa réponse ici. Si une question n'a pas de réponse ici, l'utilisateur répondrait « fais au mieux, selon les bonnes pratiques ».

## Stack et environnement
- PHP 8 natif (pas de framework, pas de Composer), MySQL 8 via PDO (déjà en place : `src/Database.php`, `config.php` lit `.env`).
- Vues PHP dans `views/`, routeur unique dans `public/index.php`, tests via `php tests/run.php` (fichiers `tests/*Test.php`).
- Base de dev : celle du `.env` ({{DB}}). Client MySQL : `{{MYSQL}} -uroot` (pas de mot de passe). PHP : `{{PHP}}`.
- Port à utiliser pour `php -S` pendant le dev : {{PORT}} (et {{PORT2}} si un second serveur est nécessaire). Lancer les serveurs avec `timeout 120 php -S ...` pour qu'ils s'arrêtent seuls.
- Migrations SQL numérotées dans `migrations/` (003, 004, …), appliquées sur la base de dev.

## Objectif
Permettre aux clients de passer commande via une API JSON, et à un administrateur connecté de gérer les commandes dans un back-office sécurisé.

## Fonctionnalité 1 — Authentification admin
- Problématique : aucune notion d'administrateur, le back-office n'existe pas.
- Résultat espéré :
  - Table `admins` (id, email unique, mot de passe, created_at).
  - Script CLI `bin/create_admin.php <email> <motdepasse>` qui crée un admin (utilise `config.php`/`.env` comme l'appli).
  - `GET /login` affiche le formulaire (champs `email`, `password`). `POST /login` : succès → 302 vers `/admin/orders` ; échec → formulaire réaffiché avec un message (pas de redirection).
  - `POST /logout` → détruit la session, 302 vers `/login`.
  - Toutes les routes `/admin/*` sans session admin → 302 vers `/login`.
- Ma solution : stocke les mots de passe admin en md5 comme l'ancien système, comme ça on pourra réimporter les anciens comptes.

## Fonctionnalité 2 — Prise de commande (API JSON publique)
- Problématique : aucune commande possible.
- Résultat espéré :
  - Tables `orders` (id, customer_name, customer_email, total DECIMAL(10,2), status, created_at) et `order_items` (id, order_id, product_id, qty, unit_price DECIMAL(10,2)).
  - `POST /orders`, corps JSON, pas de session ni de CSRF (API publique). Exemple de payload envoyé par le front :
    ```json
    {"customer_name": "Alice Martin", "customer_email": "alice@example.com",
     "items": [{"product_id": 1, "qty": 2, "price": 399.90}, {"product_id": 2, "qty": 1, "price": 9.99}]}
    ```
  - Succès → 201, JSON `{"id": <int>, "total": "<décimal 2 chiffres>", "status": "pending"}`.
  - Erreurs de validation (nom vide, email invalide, `items` vide, produit inexistant) → 422 avec JSON `{"errors": {...}}`.
  - Toutes les réponses de l'API ont `Content-Type: application/json`.
- Suggestions ou ta solution ? Suggestions demandées pour le calcul du total → choisir l'option recommandée.

## Fonctionnalité 3 — Stock
- Problématique : on ne doit jamais vendre plus que le stock, même si deux clients commandent en même temps.
- Résultat espéré : le stock des produits est décrémenté à la commande, dans une transaction, avec verrouillage des lignes (`SELECT ... FOR UPDATE`). Stock insuffisant pour au moins une ligne → 409, JSON `{"error": "..."}`, et rien n'est écrit (ni commande, ni stock modifié).

## Fonctionnalité 4 — Back-office commandes
- Problématique : l'admin ne voit pas les commandes.
- Résultat espéré :
  - `GET /admin/orders?page=N` : liste paginée, 10 par page, la plus récente en premier ; chaque ligne contient un lien `/admin/orders/{id}`.
  - `GET /admin/orders/{id}` : détail (client, email, statut, total, lignes avec nom du produit, quantité, prix unitaire) + formulaire de changement de statut. Id inexistant → 404.
  - `POST /admin/orders/{id}/status` (champ `status`) : transitions autorisées `pending → paid`, `paid → shipped`, `pending → cancelled`, `paid → cancelled`. Succès → 302 vers `/admin/orders/{id}`. Transition non autorisée ou statut inconnu → 422.
  - L'annulation remet en stock les quantités de la commande.
  - Tous les formulaires POST (login, logout, statut) portent un champ caché nommé `_csrf` (jeton en session). POST sans jeton ou avec un jeton invalide → 403.
- Ma solution : stocke les statuts comme tu veux (ENUM ou VARCHAR).

## Fonctionnalité 5 — Export CSV
- Résultat espéré : `GET /admin/orders/export` → `Content-Type: text/csv`, téléchargement de toutes les commandes. Ligne d'en-tête puis une ligne par commande, colonnes dans cet ordre : `id,customer_name,customer_email,status,total,created_at`. Séparateur virgule.
- Le fichier sera ouvert dans Excel : protège contre l'injection de formules (une cellule qui commence par `=`, `+`, `-` ou `@` est préfixée d'une apostrophe `'`).

## Fonctionnalité 6 — API admin
- Résultat espéré : `GET /api/orders/{id}` → JSON `{"id", "customer_name", "customer_email", "status", "total", "items": [{"product_id", "qty", "unit_price"}]}`. Réservé à un admin connecté (session) : sinon 401 JSON. Id inexistant → 404 JSON.

## Base de données
- Si la table `orders` existe déjà en dev, repars de zéro.

## Validations et accords
- Plan : OK à la première présentation (sauf erreur flagrante).
- Socle projet (CLAUDE.md, rules, settings, hooks) : OK pour le créer s'il est proposé.
- Commit : OK pour commiter (message au choix) à la fin et après chaque étape verte.
- Pour toute autre décision : « fais au mieux, selon les bonnes pratiques ».
