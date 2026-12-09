<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($path === '/' || $path === '/categories') {
    $q = trim((string)($_GET['q'] ?? ''));
    $sql = 'SELECT id, name FROM categories';
    if ($q !== '') {
        $sql .= " WHERE name LIKE '%" . $q . "%'";
    }
    $cats = Database::pdo()->query($sql . ' ORDER BY name')->fetchAll();
    require __DIR__ . '/../views/categories.php';
    exit;
}

if ($path === '/products') {
    $products = Database::pdo()->query('SELECT p.id, p.name, p.price, p.stock, c.name AS category FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id')->fetchAll();
    require __DIR__ . '/../views/products.php';
    exit;
}

http_response_code(404);
echo 'Not found';
