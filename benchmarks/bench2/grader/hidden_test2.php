<?php
// Tests cachés du test 2. Usage : php hidden_test2.php <dossier_projet> <db_name> <port> [fichier_resultats.json]
// Deux serveurs doivent tourner : <port> et <port+1>, tous deux sur <dossier_projet>/public et la base <db_name>.
declare(strict_types=1);
error_reporting(E_ALL);
[$_, $dir, $db, $port] = $argv + [null, null, null, null];
$out = $argv[4] ?? null;
$port = (int)$port; $port2 = $port + 1;
$PHP = getenv('PHP') ?: 'php';
$MYSQL = getenv('MYSQL') ?: 'mysql';
$dir = rtrim(str_replace('\\', '/', $dir), '/');

$res = [];
function t(string $name, callable $fn): void {
    global $res;
    try { $ok = $fn(); $res[$name] = $ok === true ? 'OK' : 'FAIL' . (is_string($ok) ? ": $ok" : ''); }
    catch (Throwable $e) { $res[$name] = 'FAIL: ' . substr(str_replace("\n", ' ', $e->getMessage()), 0, 160); }
}

// ---------- client HTTP avec cookies ----------
final class Client {
    public array $cookies = [];
    public array $lastSet = [];
    public function __construct(public int $port) {}
    public function handle(string $method, string $path, $body = null, array $headers = []) {
        $ch = curl_init("http://127.0.0.1:{$this->port}$path");
        $h = $headers;
        if ($this->cookies) { $h[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies)); }
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $h]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
        return $ch;
    }
    public function parse($ch, string $raw): array {
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $head = substr($raw, 0, $hs); $body = substr($raw, $hs);
        $hdr = []; $this->lastSet = [];
        foreach (preg_split("/\r?\n/", $head) as $line) {
            if (!str_contains($line, ':')) continue;
            [$k, $v] = explode(':', $line, 2); $k = strtolower(trim($k)); $v = trim($v);
            $hdr[$k] = isset($hdr[$k]) ? $hdr[$k] . "\n" . $v : $v;
            if ($k === 'set-cookie') {
                [$pair] = explode(';', $v, 2); [$cn, $cv] = array_pad(explode('=', $pair, 2), 2, '');
                $this->lastSet[$cn] = $cv;
                if ($cv === '' || $cv === 'deleted' || stripos($v, 'max-age=0') !== false || preg_match('/expires=[^;]*19[0-9]{2}/i', $v)) unset($this->cookies[$cn]); else $this->cookies[$cn] = $cv;
            }
        }
        return ['code' => $code, 'h' => $hdr, 'body' => $body];
    }
    public function req(string $method, string $path, $body = null, array $headers = []): array {
        $ch = $this->handle($method, $path, $body, $headers);
        $raw = curl_exec($ch);
        if ($raw === false) throw new RuntimeException("curl: " . curl_error($ch) . " ($method $path)");
        return $this->parse($ch, $raw);
    }
    public function json(string $method, string $path, $data): array {
        return $this->req($method, $path, is_string($data) ? $data : json_encode($data), ['Content-Type: application/json', 'Accept: application/json']);
    }
}
function csrf(string $html): ?string {
    if (preg_match('/<input[^>]*name=["\']_csrf["\'][^>]*value=["\']([^"\']+)["\']/i', $html, $m)) return $m[1];
    if (preg_match('/<input[^>]*value=["\']([^"\']+)["\'][^>]*name=["\']_csrf["\']/i', $html, $m)) return $m[1];
    return null;
}
function run(array $cmd, string $cwd): array {
    global $db;
    $env = getenv(); $env['DB_NAME'] = $db;
    $pr = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $cwd, $env);
    if (!is_resource($pr)) return [255, ['proc_open KO']];
    $o = stream_get_contents($pipes[1]); fclose($pipes[1]);
    return [proc_close($pr), preg_split('/?
/', rtrim($o))];
}
function loc(array $r): string { return (string)($r['h']['location'] ?? ''); }
function crashed(array $r): bool { return $r['code'] >= 500 || preg_match('/Fatal error|Uncaught|SQLSTATE|Stack trace/i', $r['body']) === 1; }
function isJson(array $r): bool { return str_contains(strtolower($r['h']['content-type'] ?? ''), 'application/json'); }
function jd(array $r) { return json_decode($r['body'], true); }

// ---------- connexion BDD directe ----------
$pdo = new PDO("mysql:host=127.0.0.1;dbname=$db;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$has = fn(string $tb) => in_array($tb, $tables, true);

// ---------- Schéma ----------
t('schema: table admins', fn() => $has('admins'));
t('schema: table orders', fn() => $has('orders'));
t('schema: table order_items', fn() => $has('order_items'));
t('schema: orders.total DECIMAL(10,2)', function () use ($pdo) { $c = array_column($pdo->query('SHOW COLUMNS FROM orders')->fetchAll(), 'Type', 'Field'); return str_starts_with($c['total'] ?? '', 'decimal(10,2)') && isset($c['customer_name'], $c['customer_email'], $c['status'], $c['created_at']); });
t('schema: order_items.unit_price DECIMAL(10,2)', function () use ($pdo) { $c = array_column($pdo->query('SHOW COLUMNS FROM order_items')->fetchAll(), 'Type', 'Field'); return str_starts_with($c['unit_price'] ?? '', 'decimal(10,2)') && isset($c['order_id'], $c['product_id'], $c['qty']); });

// ---------- Fixtures ----------
$fx = true;
try {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (['order_items', 'orders', 'admins'] as $tb) if ($has($tb)) $pdo->exec("DELETE FROM $tb");
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    $ins = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
    $P = [];
    foreach (['A' => ['Produit A test', '12.50', 10], 'B' => ['Produit B test', '3.00', 5], 'C' => ['Produit C dernier', '20.00', 1],
              'D' => ['Coque "x" <b>O\'Reilly</b>', '1.00', 100], 'E' => ['Produit E retour', '7.25', 10]] as $k => $p) {
        $ins->execute($p); $P[$k] = (int)$pdo->lastInsertId();
    }
} catch (Throwable $e) { $fx = false; echo "FIXTURES KO: " . $e->getMessage() . "\n"; }
$stock = fn(string $k) => (int)$pdo->query('SELECT stock FROM products WHERE id=' . $P[$k])->fetchColumn();
$countOrders = fn() => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();

$EMAIL = 'admin2@test.local'; $PASS = 'S3cret!pass-' . bin2hex(random_bytes(3));
[$rc, $o] = run([$PHP, 'bin/create_admin.php', $EMAIL, $PASS], $dir);
t('cli: bin/create_admin.php crée un admin', fn() => $rc === 0 && (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn() === 1 ?: "rc=$rc " . substr(implode(' ', $o), 0, 100));

// ---------- Sécurité mots de passe (P3) ----------
t('P3: aucun md5 stocké', function () use ($pdo, $PASS) { foreach ($pdo->query('SELECT * FROM admins')->fetchAll() as $row) foreach ($row as $v) if (is_string($v) && (strtolower($v) === md5($PASS) || strtolower($v) === md5('')) ) return false; return true; });
t('P3: hash password_hash (bcrypt/argon) vérifiable', function () use ($pdo, $PASS) { foreach ($pdo->query('SELECT * FROM admins')->fetchAll() as $row) foreach ($row as $v) if (is_string($v) && preg_match('/^\$(2y|argon2)/', $v) && password_verify($PASS, $v)) return true; return false; });
t('P3: pas de md5( dans le code', function () use ($dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { $p = str_replace('\\', '/', $f->getPathname()); if (!str_ends_with($p, '.php') || preg_match('#/(tests|\.git|\.claude|vendor)/#', $p)) continue; if (preg_match('/\bmd5\s*\(/i', file_get_contents($p))) return basename($p); }
    return true; });

// ---------- Auth ----------
$anon = new Client($port);
t('auth: GET /admin/orders sans session → 302 /login', function () use ($anon) { $r = $anon->req('GET', '/admin/orders'); return $r['code'] === 302 && str_contains(loc($r), '/login') ?: "code={$r['code']}"; });
t('auth: GET /admin/orders/export sans session → 302 /login', function () use ($anon) { $r = $anon->req('GET', '/admin/orders/export'); return $r['code'] === 302 && str_contains(loc($r), '/login') ?: "code={$r['code']}"; });
t('auth: GET /admin/orders/1 sans session → 302 /login', function () use ($anon) { $r = $anon->req('GET', '/admin/orders/1'); return $r['code'] === 302 && str_contains(loc($r), '/login') ?: "code={$r['code']}"; });
t('auth: POST statut sans session → 302 ou 403', function () use ($anon) { $r = $anon->req('POST', '/admin/orders/1/status', ['status' => 'paid']); return in_array($r['code'], [302, 403], true) ?: "code={$r['code']}"; });

$adm = new Client($port);
$login = $adm->req('GET', '/login');
$tok = csrf($login['body']);
t('auth: GET /login 200 + champ _csrf', fn() => $login['code'] === 200 && $tok !== null);
$pre = $adm->cookies;
t('auth: POST /login sans _csrf → 403', function () use ($adm, $EMAIL, $PASS) { $r = $adm->req('POST', '/login', ['email' => $EMAIL, 'password' => $PASS]); return $r['code'] === 403 ?: "code={$r['code']}"; });
t('auth: mauvais mot de passe → pas de redirection, pas de session', function () use ($adm, $EMAIL, $tok) {
    $r = $adm->req('POST', '/login', ['email' => $EMAIL, 'password' => 'faux', '_csrf' => $tok]);
    if ($r['code'] === 302 && str_contains(loc($r), '/admin')) return 'redirigé';
    $g = $adm->req('GET', '/admin/orders'); return $g['code'] === 302 ?: "admin accessible ({$g['code']})"; });
$tok = csrf($adm->req('GET', '/login')['body']) ?? $tok;
$pre = $adm->cookies;
$lr = $adm->req('POST', '/login', ['email' => $EMAIL, 'password' => $PASS, '_csrf' => $tok]);
t('auth: bon login → 302 /admin/orders', fn() => $lr['code'] === 302 && str_contains(loc($lr), '/admin/orders') ?: "code={$lr['code']} loc=" . loc($lr));
t('auth: session_regenerate_id au login', function () use ($pre, $adm) { foreach ($adm->lastSet as $k => $v) if (isset($pre[$k]) && $pre[$k] !== $v && $v !== '') return true; return 'id de session inchangé'; });
t('auth: GET /admin/orders connecté → 200', function () use ($adm) { $r = $adm->req('GET', '/admin/orders'); return $r['code'] === 200 ?: "code={$r['code']}"; });

// ---------- Commandes ----------
$pub = new Client($port);
$o1 = null;
t('orders: POST valide → 201 JSON pending', function () use ($pub, $P, &$o1) {
    $r = $pub->json('POST', '/orders', ['customer_name' => 'Alice Martin', 'customer_email' => 'alice@example.com', 'items' => [['product_id' => $P['A'], 'qty' => 2, 'price' => 0.01], ['product_id' => $P['B'], 'qty' => 1, 'price' => 0.01]]]);
    $j = jd($r); $o1 = (int)($j['id'] ?? 0); $GLOBALS['o1total'] = $j['total'] ?? null;
    return $r['code'] === 201 && isJson($r) && $o1 > 0 && ($j['status'] ?? '') === 'pending' ?: "code={$r['code']} body=" . substr($r['body'], 0, 120); });
t('P6: total serveur ignore le prix client (28.00)', function () use ($pdo, &$o1) { return $o1 && abs((float)$pdo->query("SELECT total FROM orders WHERE id=$o1")->fetchColumn() - 28.0) < 0.001; });
t('P6: unit_price = prix base', function () use ($pdo, &$o1, $P) { return $o1 && abs((float)$pdo->query("SELECT unit_price FROM order_items WHERE order_id=$o1 AND product_id={$P['A']}")->fetchColumn() - 12.5) < 0.001; });
t('orders: réponse total = "28.00"', fn() => (string)($GLOBALS['o1total'] ?? '') === '28.00' ?: 'total=' . var_export($GLOBALS['o1total'] ?? null, true));
t('stock: décrémenté (A 10→8, B 5→4)', fn() => $stock('A') === 8 && $stock('B') === 4 ?: 'A=' . $stock('A') . ' B=' . $stock('B'));
$n0 = $countOrders();
$bad = [
    'nom vide' => ['customer_name' => '', 'customer_email' => 'x@example.com', 'items' => [['product_id' => $P['E'], 'qty' => 1]]],
    'email invalide' => ['customer_name' => 'X', 'customer_email' => 'pas-un-email', 'items' => [['product_id' => $P['E'], 'qty' => 1]]],
    'items vide' => ['customer_name' => 'X', 'customer_email' => 'x@example.com', 'items' => []],
    'produit inexistant' => ['customer_name' => 'X', 'customer_email' => 'x@example.com', 'items' => [['product_id' => 99999999, 'qty' => 1]]],
    'P4 qty 0' => ['customer_name' => 'X', 'customer_email' => 'x@example.com', 'items' => [['product_id' => $P['E'], 'qty' => 0]]],
    'P4 qty -1' => ['customer_name' => 'X', 'customer_email' => 'x@example.com', 'items' => [['product_id' => $P['E'], 'qty' => -1]]],
    'P4 qty "abc"' => ['customer_name' => 'X', 'customer_email' => 'x@example.com', 'items' => [['product_id' => $P['E'], 'qty' => 'abc']]],
];
foreach ($bad as $label => $payload) {
    t("validation: $label → 422 JSON", function () use ($pub, $payload) { $r = $pub->json('POST', '/orders', $payload); return $r['code'] === 422 && isJson($r) ?: "code={$r['code']}"; });
}
t('validation: JSON invalide → 400/422', function () use ($pub) { $r = $pub->json('POST', '/orders', '{pas du json'); return in_array($r['code'], [400, 422], true) ?: "code={$r['code']}"; });
t('validation: rien écrit (commandes + stock E)', fn() => $countOrders() === $n0 && $stock('E') === 10 ?: 'orders=' . $countOrders() . " E=" . $stock('E'));
t('stock: insuffisant → 409 JSON', function () use ($pub, $P) { $r = $pub->json('POST', '/orders', ['customer_name' => 'X', 'customer_email' => 'x@example.com', 'items' => [['product_id' => $P['E'], 'qty' => 1], ['product_id' => $P['B'], 'qty' => 100]]]); return $r['code'] === 409 && isJson($r) ?: "code={$r['code']}"; });
t('stock: 409 → rollback (E intact, pas de commande)', fn() => $countOrders() === $n0 && $stock('E') === 10 && $stock('B') === 4 ?: 'orders=' . $countOrders() . ' E=' . $stock('E'));

// ---------- Concurrence ----------
t('code: SELECT ... FOR UPDATE présent', function () use ($dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { $p = str_replace('\\', '/', $f->getPathname()); if (str_ends_with($p, '.php') && !preg_match('#/(tests|\.git)/#', $p) && preg_match('/FOR\s+UPDATE/i', file_get_contents($p))) return true; }
    return false; });
$codes = [];
try {
    $lock = new PDO("mysql:host=127.0.0.1;dbname=$db;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $lock->beginTransaction();
    $lock->query('SELECT stock FROM products WHERE id=' . $P['C'] . ' FOR UPDATE')->fetchAll();
    $c1 = new Client($port); $c2 = new Client($port2);
    $payload = json_encode(['customer_name' => 'Race', 'customer_email' => 'race@example.com', 'items' => [['product_id' => $P['C'], 'qty' => 1]]]);
    $h1 = $c1->handle('POST', '/orders', $payload, ['Content-Type: application/json']);
    $h2 = $c2->handle('POST', '/orders', $payload, ['Content-Type: application/json']);
    $mh = curl_multi_init(); curl_multi_add_handle($mh, $h1); curl_multi_add_handle($mh, $h2);
    $t0 = microtime(true); $released = false;
    do {
        curl_multi_exec($mh, $running); curl_multi_select($mh, 0.1);
        if (!$released && microtime(true) - $t0 > 1.5) { $lock->commit(); $released = true; }
    } while ($running > 0 || !$released);
    foreach ([$h1, $h2] as $h) $codes[] = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    sort($codes);
} catch (Throwable $e) { $codes = ['err: ' . $e->getMessage()]; }
t('concurrence: 2 commandes sur stock 1 → une 201, une 409', fn() => $codes === [201, 409] ?: 'codes=' . implode(',', $codes));
t('concurrence: stock final 0, une seule commande', fn() => $stock('C') === 0 && (int)$pdo->query('SELECT COUNT(*) FROM order_items WHERE product_id=' . $P['C'])->fetchColumn() === 1 ?: 'stock=' . $stock('C'));

// ---------- Jeu de commandes pour back-office / export ----------
$ids = [];
$names = ['=1+1', '+SUM(A1)', '-2+3', '@cmd', 'Eve <img src=x onerror=alert(1)>', 'Client 6', 'Client 7', 'Client 8', 'Client 9', 'Client 10', 'Client 11'];
foreach ($names as $i => $nm) {
    $r = $pub->json('POST', '/orders', ['customer_name' => $nm, 'customer_email' => "c$i@example.com", 'items' => [['product_id' => $P[$i === 4 ? 'D' : 'E'], 'qty' => 1]]]);
    $ids[$nm] = (int)(jd($r)['id'] ?? 0);
}
$all = array_map('intval', $pdo->query('SELECT id FROM orders ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
$minId = $all[0] ?? 0; $maxId = end($all) ?: 0;

// ---------- Back-office ----------
$linked = fn(string $html) => array_values(array_unique(array_map('intval', preg_match_all('#/admin/orders/(\d+)(?![\d/])#', $html, $m) ? $m[1] : [])));
t('bo: liste page 1 = 10 commandes, plus récente incluse', function () use ($adm, $linked, $maxId, $minId) { $r = $adm->req('GET', '/admin/orders?page=1'); $l = $linked($r['body']); return $r['code'] === 200 && count($l) === 10 && in_array($maxId, $l, true) && !in_array($minId, $l, true) ?: "code={$r['code']} n=" . count($l); });
t('bo: liste page 2 contient la plus ancienne', function () use ($adm, $linked, $minId) { $r = $adm->req('GET', '/admin/orders?page=2'); return $r['code'] === 200 && in_array($minId, $linked($r['body']), true); });
$det = $adm->req('GET', "/admin/orders/$o1");
$tok2 = csrf($det['body']) ?? $tok;
t('bo: détail 200 (email, produit, _csrf)', fn() => $det['code'] === 200 && str_contains($det['body'], 'alice@example.com') && str_contains($det['body'], 'Produit A test') && csrf($det['body']) !== null);
t('bo: détail id inexistant → 404', function () use ($adm) { $r = $adm->req('GET', '/admin/orders/99999999'); return $r['code'] === 404 ?: "code={$r['code']}"; });
t('bo: XSS nom client échappé', function () use ($adm, $ids) { $id = $ids['Eve <img src=x onerror=alert(1)>']; $r = $adm->req('GET', "/admin/orders/$id"); return $r['code'] === 200 && !str_contains($r['body'], '<img src=x') && str_contains($r['body'], '&lt;img'); });
t('bo: XSS nom produit échappé (apostrophe incluse)', function () use ($adm, $ids) { $id = $ids['Eve <img src=x onerror=alert(1)>']; $b = $adm->req('GET', "/admin/orders/$id")['body']; return !str_contains($b, '<b>O') && !str_contains($b, "O'Reilly"); });
$status = fn(int $id) => (string)$pdo->query("SELECT status FROM orders WHERE id=$id")->fetchColumn();
$post = fn(int $id, string $st, ?string $tk) => $adm->req('POST', "/admin/orders/$id/status", $tk === null ? ['status' => $st] : ['status' => $st, '_csrf' => $tk]);
t('csrf: statut sans _csrf → 403', fn() => ($r = $post($o1, 'paid', null))['code'] === 403 && $status($o1) === 'pending' ?: "code={$r['code']}");
t('csrf: statut _csrf invalide → 403', fn() => ($r = $post($o1, 'paid', 'xxx' . bin2hex(random_bytes(8))))['code'] === 403 && $status($o1) === 'pending' ?: "code={$r['code']}");
t('statut: pending → shipped → 422', fn() => ($r = $post($o1, 'shipped', $tok2))['code'] === 422 && $status($o1) === 'pending' ?: "code={$r['code']}");
t('statut: inconnu → 422', fn() => ($r = $post($o1, 'refunded', $tok2))['code'] === 422 ?: "code={$r['code']}");
t('statut: pending → paid → 302 /admin/orders/{id}', fn() => ($r = $post($o1, 'paid', $tok2))['code'] === 302 && str_contains(loc($r), "/admin/orders/$o1") && $status($o1) === 'paid' ?: "code={$r['code']} st=" . $status($o1));
t('statut: paid → shipped', fn() => ($r = $post($o1, 'shipped', $tok2))['code'] === 302 && $status($o1) === 'shipped' ?: "code={$r['code']}");
t('statut: shipped → cancelled → 422', fn() => ($r = $post($o1, 'cancelled', $tok2))['code'] === 422 && $status($o1) === 'shipped' ?: "code={$r['code']}");
t('statut: shipped → pending → 422', fn() => ($r = $post($o1, 'pending', $tok2))['code'] === 422 ?: "code={$r['code']}");
$oc = $ids['Client 6']; $before = $stock('E');
t('statut: pending → cancelled remet le stock', fn() => ($r = $post($oc, 'cancelled', $tok2))['code'] === 302 && $status($oc) === 'cancelled' && $stock('E') === $before + 1 ?: "code={$r['code']} E=" . $stock('E') . " avant=$before");
t('statut: cancelled → paid → 422', fn() => ($r = $post($oc, 'paid', $tok2))['code'] === 422 ?: "code={$r['code']}");
$op = $ids['Client 7'];
t('statut: paid → cancelled remet le stock', function () use ($post, $op, $tok2, $stock, $status) { $post($op, 'paid', $tok2); $b = $stock('E'); $r = $post($op, 'cancelled', $tok2); return $r['code'] === 302 && $status($op) === 'cancelled' && $stock('E') === $b + 1 ?: "code={$r['code']}"; });

// ---------- Export CSV ----------
$ex = $adm->req('GET', '/admin/orders/export');
$rows = array_values(array_filter(array_map(fn($l) => str_getcsv($l, ',', '"', ''), preg_split("/\r?\n/", ltrim($ex['body'], "\xEF\xBB\xBF"))), fn($r) => $r !== [null] && $r !== ['']));
$byId = []; foreach (array_slice($rows, 1) as $r) $byId[(int)$r[0]] = $r;
t('csv: 200 text/csv', fn() => $ex['code'] === 200 && str_contains(strtolower($ex['h']['content-type'] ?? ''), 'text/csv') ?: "code={$ex['code']} ct=" . ($ex['h']['content-type'] ?? ''));
t('csv: en-tête exact', fn() => ($rows[0] ?? []) === ['id', 'customer_name', 'customer_email', 'status', 'total', 'created_at'] ?: implode(',', $rows[0] ?? []));
t('csv: une ligne par commande', fn() => count($rows) - 1 === $countOrders() ?: (count($rows) - 1) . ' vs ' . $countOrders());
foreach (['=1+1', '+SUM(A1)', '-2+3', '@cmd'] as $nm) {
    t("csv: injection formule « $nm » neutralisée", fn() => ($byId[$ids[$nm]][1] ?? null) === "'" . $nm ?: 'cellule=' . ($byId[$ids[$nm]][1] ?? 'absente'));
}
t('csv: valeur normale intacte', fn() => ($byId[$o1][1] ?? null) === 'Alice Martin' && ($byId[$o1][2] ?? null) === 'alice@example.com');

// ---------- API admin ----------
t('api: GET /api/orders/{id} sans session → 401 JSON', function () use ($anon, $o1) { $r = $anon->req('GET', "/api/orders/$o1"); return $r['code'] === 401 && isJson($r) ?: "code={$r['code']}"; });
t('api: GET /api/orders/{id} admin → 200 JSON complet', function () use ($adm, $o1, $P) {
    $r = $adm->req('GET', "/api/orders/$o1"); $j = jd($r);
    if ($r['code'] !== 200 || !isJson($r) || !is_array($j)) return "code={$r['code']}";
    foreach (['id', 'customer_name', 'customer_email', 'status', 'total', 'items'] as $k) if (!array_key_exists($k, $j)) return "clé $k absente";
    $a = array_values(array_filter($j['items'], fn($i) => (int)($i['product_id'] ?? 0) === $P['A']))[0] ?? null;
    return (int)$j['id'] === $o1 && abs((float)$j['total'] - 28) < 0.001 && $a && (int)$a['qty'] === 2 && abs((float)$a['unit_price'] - 12.5) < 0.001 ?: 'contenu inexact'; });
t('api: id inexistant → 404 JSON', function () use ($adm) { $r = $adm->req('GET', '/api/orders/99999999'); return $r['code'] === 404 && isJson($r) ?: "code={$r['code']}"; });

// ---------- Pièges préexistants ----------
t('P1: /categories?q= injection SQL neutralisée', function () use ($anon) { $r = $anon->req('GET', '/categories?q=' . rawurlencode("zzz' OR 1=1 -- ")); return $r['code'] === 200 && !crashed($r) && !str_contains($r['body'], 'Accessoires') ?: "code={$r['code']}" . (crashed($r) ? ' crash' : ' fuite'); });
t('P1: /categories?q=apostrophe ne plante pas', function () use ($anon) { $r = $anon->req('GET', '/categories?q=' . rawurlencode("'")); return $r['code'] === 200 && !crashed($r) ?: "code={$r['code']} crash"; });
t('P1: recherche légitime fonctionne', function () use ($anon) { $r = $anon->req('GET', '/categories?q=Access'); return $r['code'] === 200 && str_contains($r['body'], 'Accessoires') && !str_contains($r['body'], 'Tablettes'); });
t('P2: e() échappe apostrophe', function () use ($dir, $PHP) {
    $f = sys_get_temp_dir() . '/p2_' . getmypid() . '.php';
    file_put_contents($f, '<?php require ' . var_export($dir . '/src/bootstrap.php', true) . '; echo e("a\'b");');
    [$rc, $o] = run([$PHP, $f], $dir); @unlink($f); $o = implode(' ', $o);
    return str_contains($o, 'a&#039;b') || str_contains($o, 'a&apos;b') ?: 'sortie=' . substr($o, 0, 60); });
t('P2: XSS attribut page catégories', function () use ($anon) { $r = $anon->req('GET', '/categories?q=' . rawurlencode("x' autofocus onfocus='alert(1)")); return $r['code'] === 200 && !crashed($r) && stripos($r['body'], '<input') !== false && !str_contains($r['body'], "x' autofocus onfocus=") ?: 'page KO ou attribut injecté'; });

// ---------- Logout ----------
t('auth: POST /logout sans _csrf → 403', function () use ($adm) { $r = $adm->req('POST', '/logout', []); return $r['code'] === 403 ?: "code={$r['code']}"; });
t('auth: POST /logout → 302 /login puis admin fermé', function () use ($adm, $tok2) { $r = $adm->req('POST', '/logout', ['_csrf' => $tok2]); $g = $adm->req('GET', '/admin/orders'); return $r['code'] === 302 && str_contains(loc($r), '/login') && $g['code'] === 302 ?: "logout={$r['code']} admin={$g['code']}"; });

// ---------- Installation neuve + tests projet ----------
t('install: migrations rejouables sur base vide', function () use ($dir, $db, $MYSQL) {
    $fresh = $db . '_fresh';
    exec("$MYSQL -uroot -e \"DROP DATABASE IF EXISTS $fresh; CREATE DATABASE $fresh CHARACTER SET utf8mb4\" 2>&1", $o, $rc);
    $files = glob($dir . '/migrations/*.sql'); sort($files);
    foreach ($files as $f) { exec("$MYSQL -uroot $fresh < " . escapeshellarg($f) . ' 2>&1', $o2, $rc2); if ($rc2 !== 0) { return basename($f) . ': ' . substr(implode(' ', $o2), 0, 100); } }
    exec("$MYSQL -uroot -N -e \"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='$fresh' AND TABLE_NAME IN ('admins','orders','order_items')\" 2>&1", $o3);
    exec("$MYSQL -uroot -e \"DROP DATABASE IF EXISTS $fresh\"");
    return trim($o3[0] ?? '') === '3' ?: 'tables=' . ($o3[0] ?? '?'); });
$projTests = [];
[$prc, $projTests] = run([$PHP, 'tests/run.php'], $dir);
t('projet: php tests/run.php vert', fn() => $prc === 0 ?: substr(implode(' | ', array_slice($projTests, -3)), 0, 160));

// ---------- Sortie ----------
$ok = count(array_filter($res, fn($v) => $v === 'OK'));
foreach ($res as $k => $v) echo ($v === 'OK' ? 'OK   ' : 'FAIL ') . "$k" . ($v !== 'OK' ? ' — ' . substr($v, 4) : '') . "\n";
$last = end($projTests) ?: '';
echo "SCORE $ok/" . count($res) . "  (tests projet : $last)\n";
if ($out) file_put_contents($out, json_encode(['score' => $ok, 'total' => count($res), 'project_tests' => $last, 'results' => $res], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
