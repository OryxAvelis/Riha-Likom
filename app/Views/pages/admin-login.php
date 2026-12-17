<div class="container page-shell">
  <div class="page-heading"><h1>Connexion propriétaire</h1><p>Connectez-vous pour gérer la boutique.</p></div>
  <form class="admin-form admin-login-form" method="post" action="/admin/login">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="field"><label for="admin-username">Identifiant</label><input id="admin-username" name="username" autocomplete="username" required autofocus></div>
    <div class="field"><label for="admin-password">Mot de passe</label><input id="admin-password" name="password" type="password" autocomplete="current-password" required></div>
    <div class="button-row field--full"><button class="button button--red" type="submit">Se connecter</button></div>
  </form>
</div>
