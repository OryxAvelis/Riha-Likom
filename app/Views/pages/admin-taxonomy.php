<div class="container page-shell"><p class="admin-banner">Mode démonstration : l’espace propriétaire n’est pas protégé par une authentification.</p>
  <div class="admin-layout"><nav class="admin-nav" aria-label="Administration"><a href="/admin">Vue d’ensemble</a><a href="/admin/products">Produits</a><a class="is-active" href="/admin/taxonomy">Catégories & marques</a><a href="/admin/orders">Commandes</a><a href="/admin/inventory">Inventaire</a><a href="/admin/customers">Clients</a><a href="/admin/settings">Paramètres</a></nav>
    <section class="admin-content"><div class="page-heading"><h1>Catégories et marques</h1></div>
      <section class="admin-section"><h2>Catégories</h2>
        <?php foreach ($categoriesList as $category): ?><div class="inline-form">
          <form method="post" action="/admin/taxonomy/save" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="kind" value="category"><input type="hidden" name="id" value="<?= e($category['id']) ?>"><input name="name" required value="<?= e($category['name']) ?>"><select name="gender"><option value="">Tous</option><?php foreach (['homme' => 'Homme', 'femme' => 'Femme', 'unisexe' => 'Unisexe'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ($category['gender'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="button button--small" type="submit">Enregistrer</button></form>
          <?php if (!empty($category['active'])): ?><form method="post" action="/admin/taxonomy/archive"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="kind" value="category"><input type="hidden" name="id" value="<?= e($category['id']) ?>"><button class="button button--danger button--small" type="submit">Archiver</button></form><?php else: ?><span>Archivée</span><?php endif; ?>
        </div><?php endforeach; ?>
        <form method="post" action="/admin/taxonomy/save" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="kind" value="category"><input name="name" required placeholder="Nouvelle catégorie"><select name="gender"><option value="">Tous</option><option value="homme">Homme</option><option value="femme">Femme</option><option value="unisexe">Unisexe</option></select><button class="button button--red button--small" type="submit">Ajouter</button></form>
      </section>
      <section class="admin-section"><h2>Marques</h2>
        <?php foreach ($brandsList as $brand): ?><div class="inline-form">
          <form method="post" action="/admin/taxonomy/save" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="kind" value="brand"><input type="hidden" name="id" value="<?= e($brand['id']) ?>"><input name="name" required value="<?= e($brand['name']) ?>"><button class="button button--small" type="submit">Enregistrer</button></form>
          <?php if (!empty($brand['active'])): ?><form method="post" action="/admin/taxonomy/archive"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="kind" value="brand"><input type="hidden" name="id" value="<?= e($brand['id']) ?>"><button class="button button--danger button--small" type="submit">Archiver</button></form><?php else: ?><span>Archivée</span><?php endif; ?>
        </div><?php endforeach; ?>
        <form method="post" action="/admin/taxonomy/save" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="kind" value="brand"><input name="name" required placeholder="Nouvelle marque"><button class="button button--red button--small" type="submit">Ajouter</button></form>
      </section>
    </section>
  </div>
</div>
