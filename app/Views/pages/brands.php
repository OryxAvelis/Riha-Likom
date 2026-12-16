<div class="container page-shell"><div class="page-heading"><h1>Marques</h1><p>Parcourez notre sélection de maisons de parfum.</p></div>
  <div class="category-grid"><?php foreach ($brands as $brand): ?><a class="category-tile" href="/brand/<?= rawurlencode($brand['id']) ?>"><span><?= e($brand['name']) ?></span><span class="category-tile__count">Découvrir →</span></a><?php endforeach; ?></div>
</div>
