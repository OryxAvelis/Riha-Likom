<section class="hero" data-hero aria-label="Parfums à découvrir" aria-roledescription="carrousel">
  <div class="hero__track" data-hero-track aria-live="off">
    <article class="hero__slide hero__slide--red" data-hero-slide role="group" aria-roledescription="diapositive" aria-label="1 sur 2" aria-hidden="false">
      <img class="hero__image" src="/assets/images/hero-qasas-only-one.png" alt="" fetchpriority="high">
      <div class="container hero__inner"><div class="hero__copy">
        <p class="eyebrow">L’intensité du rouge</p>
        <h1>Qasas <span class="hero__highlight">Only One</span></h1>
        <p>Une fragrance affirmée signée Manasik, pour laisser votre empreinte.</p>
        <a class="button button--red hero__cta" href="/product/qasas-only-one">Découvrir Qasas Only One <span class="hero__cta-arrow" aria-hidden="true">→</span></a>
      </div></div>
    </article>
    <article class="hero__slide hero__slide--gold" data-hero-slide role="group" aria-roledescription="diapositive" aria-label="2 sur 2" aria-hidden="true" inert>
      <img class="hero__image" src="/assets/images/hero-qasas-hudson.png" alt="">
      <div class="container hero__inner"><div class="hero__copy">
        <p class="eyebrow">L’élégance signée Manasik</p>
        <h1>Qasas <span class="hero__highlight">Hudson</span></h1>
        <p>Une présence raffinée aux accents dorés, pour accompagner vos plus beaux instants.</p>
        <a class="button button--red hero__cta" href="/product/qasas-hudson">Découvrir Qasas Hudson <span class="hero__cta-arrow" aria-hidden="true">→</span></a>
      </div></div>
    </article>
    <article class="hero__slide hero__slide--oud" data-hero-slide role="group" aria-roledescription="diapositive" aria-label="3 sur 3" aria-hidden="true" inert>
      <img class="hero__image" src="/assets/images/hero-makhsouse-oud.png" alt="">
      <div class="container hero__inner"><div class="hero__copy">
        <p class="eyebrow">L’authenticité du oud</p>
        <h1>Makhsouse <span class="hero__highlight">Oud</span></h1>
        <p>Une signature précieuse de Manasik, présentée dans un écrin doré.</p>
        <a class="button button--red hero__cta" href="/products">Explorer la collection <span class="hero__cta-arrow" aria-hidden="true">→</span></a>
      </div></div>
    </article>
  </div>
  <div class="hero__controls" data-hero-controls hidden>
    <button class="hero__control-button" type="button" data-hero-previous aria-label="Diapositive précédente">‹</button>
    <div class="hero__indicators" role="group" aria-label="Choisir une diapositive">
      <button class="hero__indicator" type="button" data-hero-indicator="0" aria-label="Afficher Qasas Only One" aria-current="true"></button>
      <button class="hero__indicator" type="button" data-hero-indicator="1" aria-label="Afficher Qasas Hudson"></button>
      <button class="hero__indicator" type="button" data-hero-indicator="2" aria-label="Afficher Makhsouse Oud"></button>
    </div>
    <button class="hero__control-button" type="button" data-hero-next aria-label="Diapositive suivante">›</button>
    <button class="hero__control-button hero__control-button--pause" type="button" data-hero-toggle aria-pressed="false" aria-label="Mettre en pause le carrousel">Pause</button>
  </div>
</section>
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
