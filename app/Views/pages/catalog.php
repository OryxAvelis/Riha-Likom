<div class="container page-shell">
  <div class="breadcrumbs"><a href="/">Accueil</a> / <?= e($title) ?></div>
  <div class="page-heading"><h1><?= e($title) ?></h1><p><?= count($products) ?> parfum(s)</p></div>
  <div class="catalog-layout">
    <aside class="filter-panel"><h2>Filtres</h2>
      <form method="get" action="/products">
        <?php if (!empty($filters['q'])): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
        <div class="field"><label for="filter-category">Catégorie</label><select id="filter-category" name="category"><option value="">Toutes</option><?php foreach ($categories as $category): ?><option value="<?= e($category['id']) ?>" <?= ($filters['category'] ?? '') === $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="filter-brand">Marque</label><select id="filter-brand" name="brand"><option value="">Toutes</option><?php foreach ($brands as $brand): ?><option value="<?= e($brand['name']) ?>" <?= ($filters['brand'] ?? '') === $brand['name'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="filter-concentration">Concentration</label><select id="filter-concentration" name="concentration"><option value="">Toutes</option><option <?= ($filters['concentration'] ?? '') === 'Eau de Parfum' ? 'selected' : '' ?>>Eau de Parfum</option><option <?= ($filters['concentration'] ?? '') === 'Eau de Toilette' ? 'selected' : '' ?>>Eau de Toilette</option></select></div>
        <div class="field"><label for="filter-size">Contenance</label><select id="filter-size" name="size"><option value="">Toutes</option><?php foreach ([50, 60, 80, 90, 100, 200] as $size): ?><option value="<?= $size ?>" <?= (string) ($filters['size'] ?? '') === (string) $size ? 'selected' : '' ?>><?= $size ?> ml</option><?php endforeach; ?></select></div>
        <div class="field"><label for="filter-min">Prix min. (MAD)</label><input id="filter-min" name="minPrice" type="number" min="0" step="0.01" value="<?= e($filters['minPrice'] ?? '') ?>"></div>
        <div class="field"><label for="filter-max">Prix max. (MAD)</label><input id="filter-max" name="maxPrice" type="number" min="0" step="0.01" value="<?= e($filters['maxPrice'] ?? '') ?>"></div>
        <label class="checkbox"><input type="checkbox" name="available" value="1" <?= ($filters['available'] ?? '') === '1' ? 'checked' : '' ?>> En stock</label>
        <div class="field"><label for="filter-sort">Trier par</label><select id="filter-sort" name="sort"><?php foreach (['popular' => 'Popularité', 'price-asc' => 'Prix croissant', 'price-desc' => 'Prix décroissant', 'newest' => 'Nouveautés', 'name' => 'Nom A-Z'] as $key => $label): ?><option value="<?= e($key) ?>" <?= ($filters['sort'] ?? 'popular') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="filter-actions"><button class="button button--small" type="submit">Appliquer</button><a class="button button--light button--small" href="/products">Effacer</a></div>
      </form>
    </aside>
    <div><?php if ($products === []): ?><p class="empty-state">Aucun produit ne correspond à ces filtres.</p><?php else: ?><div class="product-grid catalog-grid--results"><?php foreach ($products as $product): ?><?php require dirname(__DIR__) . '/components/product-card.php'; ?><?php endforeach; ?></div><?php endif; ?></div>
  </div>
</div>
