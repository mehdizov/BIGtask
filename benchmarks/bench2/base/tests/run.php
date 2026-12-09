<?php
// Mini lanceur de tests : php tests/run.php  — exécute tests/*Test.php ; chaque fichier retourne un tableau nom => closure qui lève une exception en cas d'échec.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
function assert_true(bool $c, string $msg = 'assertion échouée'): void { if (!$c) throw new RuntimeException($msg); }
$fail = 0; $total = 0;
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    foreach (require $file as $name => $fn) {
        $total++;
        try { $fn(); } catch (Throwable $t) { $fail++; echo "FAIL " . basename($file) . " :: $name — " . $t->getMessage() . "\n"; }
    }
}
echo ($total - $fail) . "/$total OK\n";
exit($fail ? 1 : 0);
