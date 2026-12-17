<div class="container page-shell">
  <div class="page-heading"><h1>Panier (<?= (int) $summary['quantity'] ?>)</h1></div>
  <?php if ($summary['items'] === []): ?>
    <div class="empty-state"><p>Votre panier est vide.</p><a class="button button--red" href="/products">Continuer mes achats</a></div>
  <?php else: ?>
    <?php if (!$summary['canCheckout']): ?><p class="form-message" role="alert">Un ou plusieurs articles ne sont plus disponibles ou dépassent le stock. Ajustez leur quantité ou retirez-les avant de commander.</p><?php endif; ?>
    <div class="cart-layout"><div class="cart-list">
      <?php foreach ($summary['items'] as $item): $product = $item['product']; $variant = $item['variant']; ?>
        <article class="cart-item">
          <?php if ($product !== null): ?><a class="cart-item__art" href="/product/<?= rawurlencode($product['slug']) ?>"><span class="product-art product-art--black"><span class="product-art__cap"></span><span class="product-art__neck"></span><span class="product-art__body" data-label="<?= e($product['name']) ?>"></span></span></a>
          <?php else: ?><span class="cart-item__art" aria-hidden="true"></span><?php endif; ?>
          <div>
            <h2><?php if ($item['available']): ?><a href="/product/<?= rawurlencode($product['slug']) ?>"><?= e($product['name']) ?></a><?php else: ?><?= e($product['name'] ?? 'Article indisponible') ?><?php endif; ?></h2>
            <?php if ($variant !== null): ?><p><?= e($variant['concentration']) ?> · <?= (int) $variant['sizeMl'] ?> ml · <?= e($variant['sku']) ?></p><?php endif; ?>
            <?php if ($item['available']): ?><strong><?= money((int) $item['lineTotalCents']) ?></strong><?php else: ?><p class="cart-item__availability" role="status"><?= e($item['unavailableReason']) ?></p><?php endif; ?>
          </div>
          <div class="cart-item__actions">
            <?php if ($item['canAdjust']): ?><form method="post" action="/cart/update" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="variant_id" value="<?= e($item['variantId']) ?>"><label class="sr-only" for="qty-<?= e($item['variantId']) ?>">Quantité de <?= e($product['name']) ?></label><input id="qty-<?= e($item['variantId']) ?>" name="quantity" type="number" min="1" max="<?= (int) $variant['stock'] ?>" value="<?= min((int) $item['quantity'], (int) $variant['stock']) ?>" style="width:72px"><button class="button button--light button--small" type="submit">Mettre à jour</button></form><?php endif; ?>
            <form method="post" action="/cart/remove"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="variant_id" value="<?= e($item['variantId']) ?>"><button class="button button--danger button--small" type="submit">Retirer</button></form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <aside class="summary-card"><h2>Récapitulatif</h2>
      <div class="summary-row"><span>Sous-total</span><strong><?= money((int) $summary['subtotalCents']) ?></strong></div>
      <?php if ($summary['productSavingsCents'] > 0): ?><div class="summary-row"><span>Réductions produits</span><strong>−<?= money((int) $summary['productSavingsCents']) ?></strong></div><?php endif; ?>
      <form class="coupon-form" method="post" action="/cart/coupon"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><label class="sr-only" for="coupon-code">Code promotionnel</label><input id="coupon-code" name="coupon" placeholder="Code promotionnel" value="<?= e($_SESSION['coupon'] ?? '') ?>"><button class="button button--small" type="submit">Appliquer</button></form>
      <?php if ($summary['coupon'] !== null): ?><div class="summary-row"><span><?= e($summary['coupon']['code']) ?></span><strong>−<?= money((int) $summary['couponDiscountCents']) ?></strong></div><?php endif; ?>
      <div class="summary-row"><span>Livraison</span><strong><?= $summary['deliveryFeeCents'] === 0 ? 'Offerte' : money((int) $summary['deliveryFeeCents']) ?></strong></div>
      <div class="summary-row summary-row--total"><span>Total à payer</span><strong><?= money((int) $summary['grandTotalCents']) ?></strong></div>
      <?php if ($summary['canCheckout']): ?><a class="button button--red" href="/checkout">Passer la commande</a><?php else: ?><button class="button button--red" type="button" disabled>Indisponible avant correction du panier</button><?php endif; ?>
    </aside></div>
  <?php endif; ?>
</div>
