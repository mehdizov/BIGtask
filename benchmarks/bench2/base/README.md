# Mini-boutique
PHP 8 natif + MySQL 8 (PDO). Pas de framework, pas de Composer.

- Serveur : `php -S 127.0.0.1:<port> -t public`
- Tests : `php tests/run.php` (exécute `tests/*Test.php`)
- Migrations : `mysql -uroot <DB_NAME> < migrations/xxx.sql`, dans l'ordre des numéros.
- Base : nom dans `.env` (`DB_NAME`), lu par `config.php`.

Routes existantes : `GET /categories?q=` (liste + recherche), `GET /products` (catalogue).
