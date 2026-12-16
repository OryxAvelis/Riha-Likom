<div class="container page-shell"><div class="page-heading"><h1>Catégories</h1><p>Choisissez une catégorie pour découvrir les parfums.</p></div>
  <div class="category-grid"><?php foreach ($categories as $category): ?><a class="category-tile" href="/category/<?= rawurlencode($category['id']) ?>"><span><?= e($category['name']) ?></span><span class="category-tile__count">Découvrir →</span></a><?php endforeach; ?></div>
</div>
