<?php
$product ??= null;
$isNew = $product === null;
$current = $product ?? [
    'id' => '',
    'name' => '',
    'brand' => $brandsList[0]['name'] ?? '',
    'gender' => 'unisexe',
    'description' => '',
    'categoryIds' => [],
    'active' => true,
    'featured' => false,
    'newArrival' => false,
    'variants' => [[
        'id' => '',
        'sku' => '',
        'concentration' => 'Eau de Parfum',
        'sizeMl' => 50,
        'priceCents' => 0,
        'regularPriceCents' => 0,
        'stock' => 0,
        'active' => true,
    ]],
];
?>
<div class="container page-shell"><p class="admin-banner">Mode démonstration : l’espace propriétaire n’est pas protégé par une authentification.</p>
  <div class="admin-layout"><nav class="admin-nav" aria-label="Administration"><a href="/admin">Vue d’ensemble</a><a class="is-active" href="/admin/products">Produits</a><a href="/admin/taxonomy">Catégories & marques</a><a href="/admin/orders">Commandes</a><a href="/admin/inventory">Inventaire</a><a href="/admin/customers">Clients</a><a href="/admin/settings">Paramètres</a></nav>
    <section class="admin-content"><div class="page-heading"><h1><?= $isNew ? 'Ajouter un produit' : 'Modifier le produit' ?></h1></div>
      <form class="admin-form" method="post" action="/admin/products/save">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= e($current['id']) ?>">
        <div class="field"><label for="product-name">Nom du produit *</label><input id="product-name" name="name" required value="<?= e($current['name']) ?>"></div>
        <div class="field"><label for="product-brand">Marque *</label><select id="product-brand" name="brand" required>
          <?php $activeBrands = array_values(array_filter($brandsList, static fn(array $item): bool => ($item['active'] ?? true) === true)); ?>
          <?php if (!in_array($current['brand'], array_column($activeBrands, 'name'), true)): ?><option selected><?= e($current['brand']) ?></option><?php endif; ?>
          <?php foreach ($activeBrands as $brand): ?><option value="<?= e($brand['name']) ?>" <?= $current['brand'] === $brand['name'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label for="product-gender">Genre</label><select id="product-gender" name="gender"><option value="homme" <?= $current['gender'] === 'homme' ? 'selected' : '' ?>>Homme</option><option value="femme" <?= $current['gender'] === 'femme' ? 'selected' : '' ?>>Femme</option><option value="unisexe" <?= $current['gender'] === 'unisexe' ? 'selected' : '' ?>>Unisexe</option></select></div>
        <div class="field field--full"><label for="product-description">Description</label><textarea id="product-description" name="description"><?= e($current['description']) ?></textarea></div>
        <div class="field field--full"><span class="field-label">Catégories</span><div class="button-row"><?php foreach ($categoriesList as $category): ?><label class="checkbox"><input type="checkbox" name="category_ids[]" value="<?= e($category['id']) ?>" <?= in_array($category['id'], $current['categoryIds'], true) ? 'checked' : '' ?>><?= e($category['name']) ?></label><?php endforeach; ?></div></div>
        <label class="checkbox"><input type="checkbox" name="active" value="1" <?= !empty($current['active']) ? 'checked' : '' ?>> Actif</label>
        <label class="checkbox"><input type="checkbox" name="featured" value="1" <?= !empty($current['featured']) ? 'checked' : '' ?>> En vedette</label>
        <label class="checkbox"><input type="checkbox" name="new_arrival" value="1" <?= !empty($current['newArrival']) ? 'checked' : '' ?>> Nouveauté</label>
        <section class="variant-editor field--full"><h2>Variantes</h2><p>Le stock se gère séparément dans Inventaire. Les variantes retirées sont archivées pour conserver les références des commandes.</p>
          <div data-variant-rows data-next-index="<?= count($current['variants']) ?>">
            <?php foreach ($current['variants'] as $index => $variant): ?>
              <div class="variant-editor__row" data-variant-row>
                <input type="hidden" name="variants[<?= (int) $index ?>][id]" value="<?= e($variant['id']) ?>">
                <input name="variants[<?= (int) $index ?>][sku]" required aria-label="SKU" placeholder="SKU" value="<?= e($variant['sku']) ?>">
                <select name="variants[<?= (int) $index ?>][concentration]" aria-label="Concentration"><option <?= $variant['concentration'] === 'Eau de Parfum' ? 'selected' : '' ?>>Eau de Parfum</option><option <?= $variant['concentration'] === 'Eau de Toilette' ? 'selected' : '' ?>>Eau de Toilette</option></select>
                <input name="variants[<?= (int) $index ?>][size_ml]" type="number" min="1" max="2000" required aria-label="Contenance en ml" placeholder="ml" value="<?= (int) $variant['sizeMl'] ?>">
                <input name="variants[<?= (int) $index ?>][price]" type="number" min="0" step="0.01" required aria-label="Prix MAD" placeholder="Prix MAD" value="<?= number_format((int) $variant['priceCents'] / 100, 2, '.', '') ?>">
                <input name="variants[<?= (int) $index ?>][regular_price]" type="number" min="0" step="0.01" required aria-label="Prix normal MAD" placeholder="Prix normal MAD" value="<?= number_format((int) $variant['regularPriceCents'] / 100, 2, '.', '') ?>">
                <label class="checkbox"><input type="checkbox" name="variants[<?= (int) $index ?>][active]" value="1" <?= !empty($variant['active']) ? 'checked' : '' ?>> Actif</label>
                <button type="button" data-remove-variant aria-label="Retirer la variante">×</button>
              </div>
            <?php endforeach; ?>
          </div>
          <template id="variant-template"><div class="variant-editor__row" data-variant-row>
            <input type="hidden" name="variants[__INDEX__][id]" value="">
            <input name="variants[__INDEX__][sku]" required aria-label="SKU" placeholder="SKU">
            <select name="variants[__INDEX__][concentration]" aria-label="Concentration"><option>Eau de Parfum</option><option>Eau de Toilette</option></select>
            <input name="variants[__INDEX__][size_ml]" type="number" min="1" max="2000" required aria-label="Contenance en ml" placeholder="ml">
            <input name="variants[__INDEX__][price]" type="number" min="0" step="0.01" required aria-label="Prix MAD" placeholder="Prix MAD">
            <input name="variants[__INDEX__][regular_price]" type="number" min="0" step="0.01" required aria-label="Prix normal MAD" placeholder="Prix normal MAD">
            <label class="checkbox"><input type="checkbox" name="variants[__INDEX__][active]" value="1" checked> Actif</label>
            <button type="button" data-remove-variant aria-label="Retirer la variante">×</button>
          </div></template>
          <button class="button button--light button--small" type="button" data-add-variant>Ajouter une variante</button>
        </section>
        <div class="button-row field--full"><button class="button button--red" type="submit">Enregistrer</button><a class="button button--light" href="/admin/products">Annuler</a></div>
      </form>
    </section>
  </div>
</div>
