<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Produits</title></head><body>
<h1>Produits</h1>
<table><tr><th>#</th><th>Nom</th><th>Prix</th><th>Stock</th><th>Catégorie</th></tr>
<?php foreach ($products as $p): ?><tr><td><?= (int)$p['id'] ?></td><td><?= e($p['name']) ?></td><td><?= e($p['price']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= e((string)$p['category']) ?></td></tr><?php endforeach; ?>
</table></body></html>
