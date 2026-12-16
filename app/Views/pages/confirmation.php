<div class="container page-shell">
  <div class="page-heading"><h1>Merci pour votre commande !</h1><p>Votre commande a été enregistrée. Le paiement se fera à la livraison.</p></div>
  <p>Référence de commande</p><div class="order-reference"><?= e($order['reference']) ?></div>
  <p>Statut : <strong>En attente de confirmation</strong></p>
  <section class="admin-section"><h2>Articles commandés</h2>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Produit</th><th>Variante</th><th>Qté</th><th>Total</th></tr></thead><tbody>
      <?php foreach ($order['items'] as $item): ?><tr><td><?= e($item['productName']) ?> · <?= e($item['brand']) ?></td><td><?= e($item['concentration']) ?> · <?= (int) $item['sizeMl'] ?> ml</td><td><?= (int) $item['quantity'] ?></td><td><?= money((int) $item['lineTotalCents']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
  <div class="button-row" style="margin-top:20px"><a class="button button--red" href="/track">Suivre ma commande</a><a class="button button--light" href="/products">Continuer mes achats</a></div>
</div>
