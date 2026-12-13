<?php $sousTitre = 'Le traitement a échoué. Vos données n’ont pas été modifiées par cette page.'; ?>
<section class="panneau"><div class="vide">
  <?= Vue::icone('erreur', 28) ?>
  <p><b><?= Vue::e($message) ?></b></p>
  <p>Vérifiez que la base de données est démarrée, puis réessayez.</p>
  <?php if (!empty($detail) && defined('BANQUE_DEBUG') && BANQUE_DEBUG): ?><p class="detail-technique"><?= Vue::e($detail) ?></p><?php endif; ?>
  <a class="bouton bouton-plein" href="<?= Vue::url('accueil') ?>">Retour au tableau de bord</a>
</div></section>
