<div class="container page-shell"><p class="admin-banner">Mode démonstration : l’espace propriétaire n’est pas protégé par une authentification.</p>
  <div class="admin-layout"><nav class="admin-nav" aria-label="Administration"><a href="/admin">Vue d’ensemble</a><a href="/admin/products">Produits</a><a href="/admin/taxonomy">Catégories & marques</a><a href="/admin/orders">Commandes</a><a href="/admin/inventory">Inventaire</a><a class="is-active" href="/admin/customers">Clients</a><a href="/admin/settings">Paramètres</a></nav>
    <section class="admin-content"><div class="page-heading"><h1>Clients</h1></div>
      <?php if ($customers === []): ?><p class="empty-state">Aucun client issu des commandes.</p><?php else: ?><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Commandes</th><th>Total commandé</th></tr></thead><tbody>
        <?php foreach ($customers as $entry): ?><tr><td><?= e($entry['customer']['name']) ?></td><td><?= e($entry['customer']['phone']) ?></td><td><?= e($entry['customer']['email'] ?: '—') ?></td><td><?= count($entry['orders']) ?></td><td><?= money((int) $entry['totalCents']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div><?php endif; ?>
    </section>
  </div>
</div>
