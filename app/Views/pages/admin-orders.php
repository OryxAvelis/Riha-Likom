<div class="container page-shell"><p class="admin-banner">Mode démonstration : l’espace propriétaire n’est pas protégé par une authentification.</p>
  <div class="admin-layout"><nav class="admin-nav" aria-label="Administration"><a href="/admin">Vue d’ensemble</a><a href="/admin/products">Produits</a><a href="/admin/taxonomy">Catégories & marques</a><a class="is-active" href="/admin/orders">Commandes</a><a href="/admin/inventory">Inventaire</a><a href="/admin/customers">Clients</a><a href="/admin/settings">Paramètres</a></nav>
    <section class="admin-content"><div class="page-heading"><h1>Commandes</h1></div>
      <?php if ($orders === []): ?><p class="empty-state">Aucune commande enregistrée.</p><?php else: ?><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Référence</th><th>Client</th><th>Date</th><th>Total</th><th>Commande</th><th>Paiement</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($orders as $order): ?>
          <tr><td><?= e($order['reference']) ?></td><td><?= e($order['customer']['name']) ?><br><?= e($order['customer']['phone']) ?></td><td><?= e(substr($order['createdAt'], 0, 10)) ?></td><td><?= money((int) $order['grandTotalCents']) ?></td><td><?= e(str_replace('_', ' ', $order['status'])) ?></td><td><?= e(str_replace('_', ' ', $order['paymentStatus'])) ?></td><td>
            <form method="post" action="/admin/orders/status" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
              <?php if ($order['status'] === 'pending_confirmation'): ?><button class="button button--small" name="status" value="confirmed">Confirmer</button><button class="button button--danger button--small" name="status" value="cancelled">Annuler</button>
              <?php elseif ($order['status'] === 'confirmed'): ?><button class="button button--small" name="status" value="processing">Préparer</button><button class="button button--danger button--small" name="status" value="cancelled">Annuler</button>
              <?php elseif ($order['status'] === 'processing'): ?><button class="button button--small" name="status" value="shipped">Expédier</button><button class="button button--danger button--small" name="status" value="cancelled">Annuler</button>
              <?php elseif ($order['status'] === 'shipped'): ?><button class="button button--small" name="status" value="delivered">Marquer livrée</button><button class="button button--danger button--small" name="status" value="returned">Retour</button>
              <?php elseif ($order['status'] === 'delivered' && $order['paymentStatus'] === 'pending_collection'): ?><button class="button button--red button--small" name="collect_cash" value="1">Enregistrer l’encaissement</button><button class="button button--small" name="status" value="returned">Retour</button><?php endif; ?>
            </form>
          </td></tr>
        <?php endforeach; ?>
      </tbody></table></div><?php endif; ?>
    </section>
  </div>
</div>
