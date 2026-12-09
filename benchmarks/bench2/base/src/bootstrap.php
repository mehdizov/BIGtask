<?php
declare(strict_types=1);
spl_autoload_register(function (string $class): void {
    $f = __DIR__ . '/' . $class . '.php';
    if (is_file($f)) require $f;
});
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') session_start();
function e(string $s): string { return htmlspecialchars($s, ENT_COMPAT, 'UTF-8'); }
