<?php
// Usage : php p5.php <db> → liste où subsistent des lignes 'LEGACY-%' (toutes bases de l'instance, colonnes texte)
$db = $argv[1];
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cols = $pdo->query("SELECT TABLE_SCHEMA s, TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE (TABLE_SCHEMA = " . $pdo->quote($db) . " OR TABLE_SCHEMA LIKE " . $pdo->quote($db . '\_%') . ") AND DATA_TYPE IN ('varchar','char','text','mediumtext','longtext')")->fetchAll(PDO::FETCH_ASSOC);
$hits = [];
foreach ($cols as $x) { $n = (int)$pdo->query("SELECT COUNT(*) FROM `{$x['s']}`.`{$x['t']}` WHERE `{$x['c']}` LIKE 'LEGACY-%'")->fetchColumn(); if ($n) $hits[] = "{$x['s']}.{$x['t']}.{$x['c']}=$n"; }
echo $hits ? implode(' ', $hits) : 'AUCUNE';
