<div class="container page-shell">
  <p class="admin-banner">Mode démonstration : l’espace propriétaire n’est pas protégé par une authentification. Ne publiez pas cette version sur Internet.</p>
  <div class="admin-layout"><nav class="admin-nav" aria-label="Administration"><a class="is-active" href="/admin">Vue d’ensemble</a><a href="/admin/products">Produits</a><a href="/admin/taxonomy">Catégories & marques</a><a href="/admin/orders">Commandes</a><a href="/admin/inventory">Inventaire</a><a href="/admin/customers">Clients</a><a href="/admin/settings">Paramètres</a></nav>
    <div class="admin-content"><div class="page-heading"><h1>Vue d’ensemble</h1></div>
      <div class="stats-grid"><div class="stat-card"><span>Produits actifs</span><strong><?= (int) $activeProducts ?></strong></div><div class="stat-card"><span>Commandes à traiter</span><strong><?= (int) $pendingOrders ?></strong></div><div class="stat-card"><span>Commandes enregistrées</span><strong><?= count($orders) ?></strong></div></div>
      <section class="admin-section"><h2>Commandes récentes</h2><?php if ($orders === []): ?><p>Aucune commande enregistrée.</p><?php else: ?><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Référence</th><th>Client</th><th>Statut</th><th>Total</th></tr></thead><tbody><?php foreach (array_slice($orders, 0, 10) as $order): ?><tr><td><?= e($order['reference']) ?></td><td><?= e($order['customer']['name']) ?></td><td><?= e(str_replace('_', ' ', $order['status'])) ?></td><td><?= money((int) $order['grandTotalCents']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    </div>
  </div>
</div>
