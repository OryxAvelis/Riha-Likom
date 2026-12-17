<?php
$flashMessage = $flashMessage ?? take_flash();
$cartCount = $cartCount ?? 0;
$categories = $categories ?? [];
?>
<!doctype html>
<html lang="fr" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Parfums sélectionnés, livraison partout au Maroc et paiement à la livraison.">
  <title><?= e(($storeName ?? 'Riha Like') . ' — ' . ($title ?? 'Accueil')) ?></title>
  <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
  <a class="skip-link" href="#main-content">Aller au contenu</a>
  <div class="topbar"><div class="container topbar__inner">
    <p class="topbar__message">Livraison partout au Maroc · Paiement à la livraison</p>
    <div class="topbar__links"><a href="/track">Suivre ma commande</a><a href="/wishlist">Ma liste</a></div>
  </div></div>
  <header class="site-header">
    <div class="container header__inner">
      <a class="brand" href="/" aria-label="<?= e($storeName ?? 'Riha Like') ?> — accueil">
        <img class="brand__mark" src="/assets/images/riha-likom-mark.png" alt="">
        <span class="brand__copy"><strong>Riha <span>Like</span></strong><small>Votre parfumerie en ligne au Maroc</small></span>
      </a>
      <button class="menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Ouvrir le menu"><span></span></button>
      <nav id="primary-navigation" class="main-nav" aria-label="Navigation principale">
        <a href="/">Accueil</a>
        <a href="/products">Parfums</a>
        <a href="/categories">Catégories</a>
        <a href="/brands">Marques</a>
        <a href="/about">À propos</a>
      </nav>
      <div class="header-tools">
        <form class="search" action="/products" method="get" role="search">
          <label class="sr-only" for="site-search">Rechercher un parfum</label>
          <button class="search__toggle" type="button" aria-expanded="false" aria-controls="site-search" aria-label="Ouvrir la recherche">⌕</button>
          <div class="search__control"><input id="site-search" name="q" placeholder="Rechercher un parfum"><button class="search__submit" type="submit" aria-label="Rechercher">⌕</button></div>
        </form>
        <a class="wishlist-link" href="/wishlist" aria-label="Ma liste de souhaits"><span aria-hidden="true">♡</span></a>
        <a class="cart-link" href="/cart" aria-label="Panier, <?= (int) $cartCount ?>">🛒<span class="cart-badge"><?= (int) $cartCount ?></span></a>
      </div>
    </div>
  </header>
  <?php if ($flashMessage !== null): ?>
    <div class="container" role="<?= ($flashMessage['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
      <p class="form-message <?= ($flashMessage['type'] ?? '') === 'error' ? '' : 'form-message--success' ?>"><?= e($flashMessage['message'] ?? '') ?></p>
    </div>
  <?php endif; ?>
  <main id="main-content">
    <?php if (!empty($adminPage)): ?><div class="container admin-session-tools"><form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="button button--light button--small" type="submit">Déconnexion</button></form></div><?php endif; ?>
    <?= $content ?>
  </main>
  <footer class="site-footer">
    <div class="container footer__inner">
      <div><h2><?= e($storeName ?? 'Riha Like') ?></h2><p>Votre parfumerie en ligne au Maroc</p><p>Démonstration locale. Le catalogue et les commandes sont stockés dans des fichiers JSON sur le serveur.</p></div>
      <div class="footer-links"><h2>Découvrir</h2><a href="/products">Tous les parfums</a><a href="/categories">Catégories</a><a href="/brands">Marques</a><a href="/wishlist">Ma liste</a></div>
      <div class="footer-links"><h2>Besoin d’aide ?</h2><a href="/track">Suivre ma commande</a><a href="/contact">Contact</a><a href="/information">Informations</a><a href="/admin">Espace propriétaire — démo</a></div>
    </div>
    <div class="container footer-note">© <?= date('Y') ?> <?= e($storeName ?? 'Riha Like') ?> · <a href="/information">Informations & confidentialité</a></div>
  </footer>
  <script src="/assets/js/storefront.js" defer></script>
  <?php foreach ($scripts ?? [] as $script): ?><script src="<?= e($script) ?>" defer></script><?php endforeach; ?>
</body>
</html>
