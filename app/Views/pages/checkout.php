<?php $values = $_SESSION['checkout_values'] ?? []; ?>
<div class="container page-shell"><div class="page-heading"><h1>Finaliser la commande</h1><p>Paiement à la livraison · Aucune donnée bancaire n’est demandée.</p></div>
  <div class="checkout-layout">
    <form class="checkout-form" method="post" action="/checkout">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="checkout_nonce" value="<?= e($_SESSION['checkout_nonce'] ?? '') ?>">
      <h2 class="field--full">Vos coordonnées</h2>
      <?php foreach ([
          'name' => ['Nom complet', 'text', 'name'],
          'phone' => ['Téléphone', 'tel', 'tel'],
          'email' => ['E-mail (facultatif)', 'email', 'email'],
          'city' => ['Ville', 'text', 'address-level2'],
          'region' => ['Région', 'text', 'address-level1'],
      ] as $key => [$label, $type, $autocomplete]): ?>
        <div class="field"><label for="checkout-<?= e($key) ?>"><?= e($label) ?><?= $key !== 'email' ? ' *' : '' ?></label><input id="checkout-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>" value="<?= e($values[$key] ?? '') ?>" <?= $key !== 'email' ? 'required' : '' ?>></div>
      <?php endforeach; ?>
      <div class="field field--full"><label for="checkout-address">Adresse complète *</label><textarea id="checkout-address" name="address" autocomplete="street-address" minlength="8" required><?= e($values['address'] ?? '') ?></textarea></div>
      <div class="field field--full"><label for="checkout-instructions">Instructions (facultatif)</label><textarea id="checkout-instructions" name="instructions"><?= e($values['instructions'] ?? '') ?></textarea></div>
      <fieldset><legend>Paiement</legend><p>Paiement en espèces à la livraison.</p></fieldset>
      <div class="button-row field--full"><button class="button button--red" type="submit">Confirmer la commande</button><a class="button button--light" href="/cart">Retour au panier</a></div>
    </form>
    <aside class="summary-card"><h2>Récapitulatif</h2>
      <?php foreach ($summary['items'] as $item): ?><div class="summary-row"><span><?= e($item['product']['name']) ?> · <?= (int) $item['variant']['sizeMl'] ?> ml × <?= (int) $item['quantity'] ?></span><strong><?= money((int) $item['lineTotalCents']) ?></strong></div><?php endforeach; ?>
      <div class="summary-row"><span>Sous-total</span><strong><?= money((int) $summary['subtotalCents']) ?></strong></div>
      <?php if ($summary['couponDiscountCents'] > 0): ?><div class="summary-row"><span>Code <?= e($summary['coupon']['code']) ?></span><strong>−<?= money((int) $summary['couponDiscountCents']) ?></strong></div><?php endif; ?>
      <div class="summary-row"><span>Livraison</span><strong><?= $summary['deliveryFeeCents'] === 0 ? 'Offerte' : money((int) $summary['deliveryFeeCents']) ?></strong></div>
      <div class="summary-row summary-row--total"><span>Total</span><strong><?= money((int) $summary['grandTotalCents']) ?></strong></div>
    </aside>
  </div>
</div>
