<?php $sousTitre = 'Situation de l’agence, ' . Vue::dateLongue() . '.'; ?>
<div class="indicateurs">
  <div class="indicateur"><span class="pastille-ico"><?= Vue::icone('clients') ?></span><div><span class="valeur"><?= $nbClients ?></span><span class="libelle">Clients</span></div></div>
  <div class="indicateur"><span class="pastille-ico"><?= Vue::icone('comptes') ?></span><div><span class="valeur"><?= $nbComptes ?></span><span class="libelle">Comptes ouverts</span></div></div>
  <div class="indicateur"><span class="pastille-ico"><?= Vue::icone('carte') ?></span><div><span class="valeur"><?= $nbCartes ?></span><span class="libelle">Cartes associées</span></div></div>
  <div class="indicateur principal"><div><span class="valeur"><?= Vue::fcfaMontant($totalSoldes) ?> <small>FCFA</small></span><span class="libelle">Encours total des comptes</span></div></div>
</div>

<nav class="raccourcis" aria-label="Actions rapides">
  <a href="<?= Vue::url('client-nouveau') ?>"><span class="pastille-ico"><?= Vue::icone('clients') ?></span><span><b>Créer un client</b><small>Il doit être majeur</small></span></a>
  <a href="<?= Vue::url('compte-nouveau') ?>"><span class="pastille-ico"><?= Vue::icone('comptes') ?></span><span><b>Ouvrir un compte</b><small>Courant, épargne, investissement</small></span></a>
  <a href="<?= Vue::url('operations') ?>"><span class="pastille-ico"><?= Vue::icone('operations') ?></span><span><b>Dépôt ou retrait</b><small>Sur un compte actif</small></span></a>
</nav>

<section class="panneau">
  <div class="panneau-tete"><h2>Dernières transactions</h2><a href="<?= Vue::url('transactions') ?>">Tout afficher</a></div>
  <?php require __DIR__ . '/_table_transactions.php'; ?>
</section>
