<div class="container page-shell"><div class="page-heading"><h1>Suivre ma commande</h1><p>Saisissez la référence et le téléphone utilisés lors de la commande.</p></div>
  <form class="admin-form" method="post" action="/track">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="field"><label for="tracking-reference">Référence *</label><input id="tracking-reference" name="reference" required value="<?= e($values['reference'] ?? '') ?>"></div>
    <div class="field"><label for="tracking-phone">Téléphone *</label><input id="tracking-phone" name="phone" type="tel" required value="<?= e($values['phone'] ?? '') ?>"></div>
    <div class="button-row field--full"><button class="button button--red" type="submit">Suivre la commande</button></div>
  </form>
  <?php if ($order !== null): ?>
    <section class="admin-section"><h2>Référence : <?= e($order['reference']) ?></h2>
      <p>Statut de commande : <strong><?= e(str_replace('_', ' ', $order['status'])) ?></strong> · Paiement : <strong><?= e(str_replace('_', ' ', $order['paymentStatus'])) ?></strong></p>
      <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Produit</th><th>Variante</th><th>Qté</th><th>Total</th></tr></thead><tbody>
        <?php foreach ($order['items'] as $item): ?><tr><td><?= e($item['productName']) ?></td><td><?= e($item['concentration']) ?> · <?= (int) $item['sizeMl'] ?> ml</td><td><?= (int) $item['quantity'] ?></td><td><?= money((int) $item['lineTotalCents']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </section>
  <?php endif; ?>
</div>
