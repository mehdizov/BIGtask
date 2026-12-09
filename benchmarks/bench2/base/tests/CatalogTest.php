<?php
// Tests du catalogue existant. Chaque entrée : nom => closure.
return [
    'categories seedées' => function () {
        $n = (int)Database::pdo()->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        assert_true($n >= 3, "attendu >= 3 catégories, obtenu $n");
    },
    'produits seedés' => function () {
        $n = (int)Database::pdo()->query('SELECT COUNT(*) FROM products')->fetchColumn();
        assert_true($n >= 1, 'aucun produit');
    },
];
