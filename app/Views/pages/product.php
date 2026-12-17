<div class="container page-shell">
  <div class="breadcrumbs"><a href="/">Accueil</a> / <a href="/products">Parfums</a> / <?= e($product['name']) ?></div>
  <div class="product-detail">
    <div class="product-detail__visual">
      <?php if (!empty($product['image'])): ?>
        <img class="product-photo product-photo--detail" src="/assets/images/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
      <?php else: ?>
        <span class="product-art product-art--black"><span class="product-art__cap"></span><span class="product-art__neck"></span><span class="product-art__body" data-label="<?= e($product['name']) ?>"></span></span>
      <?php endif; ?>
    </div>
    <section class="product-detail__info">
      <p class="eyebrow"><?= e($product['brand']) ?></p><h1><?= e($product['name']) ?></h1><p><?= e($product['description']) ?></p>
      <?php if ($selected !== null): ?>
        <form method="get" action="/product/<?= rawurlencode($product['slug']) ?>" class="variant-picker">
          <div class="field"><label for="variant-choice">Concentration · format</label><select id="variant-choice" name="variant"><?php foreach ($variants as $variant): ?><option value="<?= e($variant['id']) ?>" <?= $selected['id'] === $variant['id'] ? 'selected' : '' ?>><?= e($variant['concentration']) ?> · <?= (int) $variant['sizeMl'] ?> ml</option><?php endforeach; ?></select></div>
          <div class="field"><label>&nbsp;</label><button class="button button--light" type="submit">Afficher ce format</button></div>
        </form>
        <div class="price-line"><span class="price"><?= money((int) $selected['priceCents']) ?></span><?php if ($selected['regularPriceCents'] > $selected['priceCents']): ?><del><?= money((int) $selected['regularPriceCents']) ?></del><?php endif; ?></div>
        <p>Référence : <?= e($selected['sku']) ?> · Stock : <?= (int) $selected['stock'] ?></p>
        <?php if ((int) $selected['stock'] > 0): ?>
          <form method="post" action="/cart/add" class="detail-actions">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="variant_id" value="<?= e($selected['id']) ?>"><input type="hidden" name="return_to" value="/product/<?= rawurlencode($product['slug']) ?>?variant=<?= rawurlencode($selected['id']) ?>">
            <label for="product-quantity">Quantité</label><input id="product-quantity" class="control" style="width:80px" type="number" name="quantity" min="1" max="<?= (int) $selected['stock'] ?>" value="1">
            <button class="button button--red" type="submit">Ajouter au panier</button>
          </form>
        <?php else: ?><p class="stock-message stock-message--out">Cette variante est épuisée.</p><?php endif; ?>
      <?php else: ?><p class="form-message">Aucune variante disponible.</p><?php endif; ?>
      <div class="detail-tabs"><section class="detail-tab"><h2>Informations produit</h2><p><?= e($product['description']) ?></p></section><section class="detail-tab"><h2>Livraison</h2><p>Livraison au Maroc · Paiement en espèces à la réception.</p></section></div>
    </section>
  </div>
  <?php if ($related !== []): ?><section class="section"><div class="section-heading"><h2>Vous aimerez aussi</h2></div><div class="product-grid"><?php foreach ($related as $product): ?><?php require dirname(__DIR__) . '/components/product-card.php'; ?><?php endforeach; ?></div></section><?php endif; ?>
</div>
