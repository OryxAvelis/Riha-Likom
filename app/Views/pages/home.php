<section class="hero"><div class="container hero__inner">
  <div class="hero__copy"><p class="eyebrow">Le parfum qu’il vous faut</p><h1>Trouvez votre prochain parfum</h1><p>Des parfums pour chaque jour, à des prix accessibles.</p><a class="button button--red" href="/products">Voir la collection</a></div>
  <div class="hero__art" role="img" aria-label="Flacon de parfum"><span class="hero__dot"></span><span class="hero__platform"></span><span class="bottle"><span class="bottle__cap"></span><span class="bottle__neck"></span><span class="bottle__body"><span class="bottle__label">PARFUM<small>MAROC</small></span></span></span></div>
</div></section>
<section class="category-strip container"><div class="category-grid">
  <?php foreach ($categories as $category): ?>
    <a class="category-tile" href="/category/<?= rawurlencode($category['id']) ?>"><span><?= e($category['name']) ?></span><span class="category-tile__count">Voir</span></a>
  <?php endforeach; ?>
</div></section>
<section class="benefits"><div class="container benefits__inner"><div class="benefit">Livraison partout au Maroc</div><div class="benefit">Paiement à la livraison</div><div class="benefit">Service client</div></div></section>
<?php if ($featured !== []): ?>
  <section class="section container">
    <div class="section-heading"><div><h2>En vedette</h2><p>Une sélection de parfums à découvrir.</p></div><a class="text-link" href="/products">Voir tout</a></div>
    <div class="product-grid"><?php foreach (array_slice($featured, 0, 4) as $product): ?><?php require dirname(__DIR__) . '/components/product-card.php'; ?><?php endforeach; ?></div>
  </section>
<?php endif; ?>
