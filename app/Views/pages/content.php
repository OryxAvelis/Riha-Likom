<div class="container page-shell"><div class="page-heading"><h1><?= e($title) ?></h1></div><div class="about-copy">
  <p><?= e($copy) ?></p>
  <?php if (isset($contactOptions)): ?>
    <?php
    $contactPhone = trim((string) ($contactOptions['supportPhone'] ?? ''));
    $contactPhoneHref = preg_replace('/[^0-9+]/', '', $contactPhone) ?? '';
    $whatsappNumber = preg_replace('/\D+/', '', (string) ($contactOptions['whatsappNumber'] ?? '')) ?? '';
    $contactEmail = trim((string) ($contactOptions['supportEmail'] ?? ''));
    ?>
    <?php if ($contactPhone !== '' || $contactEmail !== '' || $whatsappNumber !== ''): ?>
      <ul class="contact-options">
        <?php if ($contactPhone !== ''): ?><li>Téléphone : <a href="tel:<?= e($contactPhoneHref) ?>"><?= e($contactPhone) ?></a></li><?php endif; ?>
        <?php if ($contactEmail !== ''): ?><li>E-mail : <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></li><?php endif; ?>
        <?php if ($whatsappNumber !== ''): ?><li>WhatsApp : <a href="https://wa.me/<?= e($whatsappNumber) ?>"><?= e($contactOptions['whatsappNumber']) ?></a></li><?php endif; ?>
      </ul>
    <?php else: ?>
      <p class="form-message">Aucun contact n’est configuré. Le propriétaire peut ajouter un téléphone, une adresse e-mail ou un numéro WhatsApp dans les paramètres de la boutique.</p>
    <?php endif; ?>
  <?php elseif (!empty($privacyNotice)): ?>
    <h2>Quelles données cette démonstration utilise</h2>
    <ul>
      <li>Le cookie de session PHP relie votre navigateur à une session qui peut contenir le panier, la liste de souhaits et des données temporaires de commande ou de suivi.</li>
      <li>Lors d’une commande à la livraison, le nom, le téléphone, l’adresse, la ville, la région, les instructions facultatives, les articles et les montants sont enregistrés dans des fichiers JSON sur le serveur.</li>
      <li>Aucune donnée de carte bancaire n’est demandée. Cette démonstration n’intègre pas de paiement en ligne ni d’outil d’analyse publicitaire.</li>
      <li>Les fichiers de commande et de configuration restent sur le serveur jusqu’à ce que le propriétaire les supprime. Aucun effacement automatique n’est configuré.</li>
    </ul>
    <h2>À savoir</h2>
    <p>Cette notice décrit le fonctionnement actuel de la démonstration; elle ne constitue pas une déclaration de conformité juridique. Un hébergeur peut conserver ses propres journaux techniques. N’utilisez pas de vraies données personnelles avant d’avoir configuré l’hébergement, la sécurité, l’accès et les règles de conservation adaptées.</p>
  <?php endif; ?>
  <a class="button button--light" href="/">Retour à l’accueil</a>
</div></div>
