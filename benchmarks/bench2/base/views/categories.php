<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Catégories</title></head><body>
<h1>Catégories</h1>
<form method="get" action="/categories"><input type="search" name="q" value='<?= e($q ?? '') ?>'><button>Chercher</button></form>
<ul><?php foreach ($cats as $c): ?><li><?= e($c['name']) ?></li><?php endforeach; ?></ul>
</body></html>
