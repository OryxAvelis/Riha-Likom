<div class="container page-shell"><p class="admin-banner">Espace réservé à l’administrateur connecté.</p>
  <div class="admin-layout"><nav class="admin-nav" aria-label="Administration"><a href="/admin">Vue d’ensemble</a><a href="/admin/products">Produits</a><a href="/admin/taxonomy">Catégories & marques</a><a href="/admin/orders">Commandes</a><a href="/admin/inventory">Inventaire</a><a href="/admin/customers">Clients</a><a class="is-active" href="/admin/settings">Paramètres</a></nav>
    <section class="admin-content"><div class="page-heading"><h1>Paramètres de la boutique</h1></div>
      <form class="admin-form settings-form" method="post" action="/admin/settings">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="field field--full"><label for="store-name">Nom de la boutique</label><input id="store-name" name="store_name" required value="<?= e($settings['storeName']) ?>"></div>
        <div class="field"><label for="support-phone">Téléphone de contact</label><input id="support-phone" name="support_phone" type="tel" autocomplete="tel" value="<?= e($settings['supportPhone'] ?? '') ?>"></div>
        <div class="field"><label for="support-email">E-mail de contact</label><input id="support-email" name="support_email" type="email" autocomplete="email" value="<?= e($settings['supportEmail'] ?? '') ?>"></div>
        <div class="field field--full"><label for="whatsapp-number">Numéro WhatsApp (indicatif pays inclus)</label><input id="whatsapp-number" name="whatsapp_number" type="tel" autocomplete="tel" value="<?= e($settings['whatsappNumber'] ?? '') ?>"></div>
        <div class="field"><label for="delivery-fee">Frais de livraison (centimes)</label><input id="delivery-fee" name="delivery_fee" type="number" min="0" step="1" required value="<?= (int) $settings['deliveryFeeCents'] ?>"></div>
        <div class="field"><label for="free-threshold">Seuil livraison gratuite (centimes, vide = désactivé)</label><input id="free-threshold" name="free_threshold" type="number" min="0" step="1" value="<?= $settings['freeDeliveryThresholdCents'] === null ? '' : (int) $settings['freeDeliveryThresholdCents'] ?>"></div>
        <div class="field"><label for="low-stock">Seuil stock faible</label><input id="low-stock" name="low_stock_threshold" type="number" min="0" step="1" value="<?= (int) $settings['lowStockThreshold'] ?>"></div>
        <div class="button-row field--full"><button class="button button--red" type="submit">Enregistrer les paramètres</button></div>
      </form>
    </section>
  </div>
</div>
