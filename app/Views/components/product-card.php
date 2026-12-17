<?php
$activeVariants = array_values(array_filter(
    $product['variants'] ?? [],
    static fn(array $variant): bool => ($variant['active'] ?? true) === true
));
usort($activeVariants, static fn(array $a, array $b): int => (int) $a['priceCents'] <=> (int) $b['priceCents']);
$variant = $activeVariants[0] ?? null;
$toneMap = ['noir' => 'black', 'black' => 'black', 'pearl' => 'white', 'rose' => 'red', 'pink' => 'red', 'blue' => 'gray', 'amber' => 'red'];
$tone = $toneMap[$product['imageTone'] ?? 'black'] ?? 'black';
$onWishlist = in_array($product['slug'], $_SESSION['wishlist'] ?? [], true);
?>
<article class="product-card">
  <a class="product-card__visual<?= !empty($product['image']) ? ' product-card__visual--photo' : '' ?>" href="/product/<?= rawurlencode($product['slug']) ?>" aria-label="Voir <?= e($product['name']) ?>">
    <?php if ($variant !== null && $variant['regularPriceCents'] > $variant['priceCents']): ?>
      <span class="discount-tag">−<?= (int) round(($variant['regularPriceCents'] - $variant['priceCents']) * 100 / $variant['regularPriceCents']) ?>%</span>
    <?php endif; ?>
    <?php if (!empty($product['image'])): ?>
      <img class="product-photo product-photo--card" src="/assets/images/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
    <?php else: ?>
      <span class="product-art product-art--<?= e($tone) ?>"><span class="product-art__cap"></span><span class="product-art__neck"></span><span class="product-art__body" data-label="<?= e($product['name']) ?>"></span></span>
    <?php endif; ?>
  </a>
  <div class="product-card__body">
    <div class="product-card__meta"><span><?= e($product['brand']) ?></span><span><?= e($product['gender'] ?? '') ?></span></div>
    <h3><a href="/product/<?= rawurlencode($product['slug']) ?>"><?= e($product['name']) ?></a></h3>
    <?php if ($variant !== null): ?>
      <p><?= e($variant['concentration']) ?> · <?= (int) $variant['sizeMl'] ?> ml</p>
      <div class="price-line"><span class="price"><?= money((int) $variant['priceCents']) ?></span><?php if ($variant['regularPriceCents'] > $variant['priceCents']): ?><del><?= money((int) $variant['regularPriceCents']) ?></del><?php endif; ?></div>
    <?php endif; ?>
    <div class="product-card__actions">
      <?php if ($variant !== null && (int) $variant['stock'] > 0): ?>
        <form method="post" action="/cart/add">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="variant_id" value="<?= e($variant['id']) ?>">
          <input type="hidden" name="quantity" value="1">
          <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/products') ?>">
          <button class="button button--red button--small" type="submit">Ajouter au panier</button>
        </form>
      <?php else: ?>
        <span class="stock-message stock-message--out">Épuisé</span>
      <?php endif; ?>
      <form method="post" action="/wishlist/toggle">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="slug" value="<?= e($product['slug']) ?>">
        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/products') ?>">
        <button class="wishlist-button" type="submit" aria-label="<?= $onWishlist ? 'Retirer de ma liste' : 'Ajouter à ma liste' ?>" aria-pressed="<?= $onWishlist ? 'true' : 'false' ?>"><?= $onWishlist ? '♥' : '♡' ?></button>
      </form>
    </div>
  </div>
</article>
