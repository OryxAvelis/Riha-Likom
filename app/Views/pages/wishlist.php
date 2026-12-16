<div class="container page-shell"><div class="page-heading"><h1>Ma liste</h1></div>
  <?php if ($products === []): ?><div class="empty-state"><p>Votre liste est encore vide.</p><a class="button button--red" href="/products">Parcourir les parfums</a></div>
  <?php else: ?><div class="product-grid"><?php foreach ($products as $product): ?><?php require dirname(__DIR__) . '/components/product-card.php'; ?><?php endforeach; ?></div><?php endif; ?>
</div>
