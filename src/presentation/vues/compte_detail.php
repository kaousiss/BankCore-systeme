<?php
$etat = $compte['etat'];
$sousTitre = '<a class="retour" href="' . Vue::url('comptes') . '">' . Vue::icone('retour', 14) . 'Tous les comptes</a>';
$gestion = [
    ['GELER',    'Geler le compte',    $etat === 'ACTIF',    'Geler ce compte ? Dépôts et retraits seront bloqués.', ''],
    ['ACTIF',    'Réactiver le compte', $etat === 'GELER',   '', ''],
    ['CLOTURER', 'Clôturer le compte', $etat !== 'CLOTURER', 'Clôturer définitivement ce compte ? Cette action est irréversible.', 'bouton-danger'],
];
$carte = $compte['carte'];
?>
<section class="panneau fiche">
  <div class="fiche-gauche">
    <span class="avatar grand <?= Vue::teinte($compte['clientNom']) ?>"><?= Vue::e(Vue::initiales($compte['clientNom'])) ?></span>
    <div>
      <div class="fiche-ligne"><span class="type-compte"><?= Vue::e(Vue::typeCompte($compte['type'])) ?></span><?= Vue::pastilleCompte($etat) ?></div>
      <div class="numero-grand"><?= Vue::e($compte['numero']) ?></div>
      <div class="discret">Titulaire : <?= Vue::e($compte['clientNom']) ?></div>
    </div>
  </div>
  <div class="fiche-solde">
    <span class="libelle">Solde disponible</span>
    <span class="solde-grand"><?= Vue::fcfaMontant($compte['solde']) ?> <small>FCFA</small></span>
  </div>
</section>

<div class="grille-compte">
  <section class="panneau">
    <div class="panneau-tete"><h2>Carte bancaire</h2></div>
    <div class="panneau-corps">
    <?php if ($carte): $carteActive = $carte['etat'] === 'ACTIF'; $carteExpiree = $carte['etat'] === 'EXPIREE'; ?>
      <div class="carte-bancaire <?= $carteActive ? '' : 'bloquee' ?>">
        <div class="haut"><span class="nom-banque">Banque</span><?= Vue::icone('sans_contact', 22) ?></div>
        <div class="puce-or"></div>
        <div class="num-carte"><?= Vue::e(str_replace('*', '•', $carte['numeroMasque'])) ?></div>
        <div class="bas">
          <span><small>Titulaire</small><?= Vue::e($compte['clientNom']) ?></span>
          <span><small><?= $carteActive ? 'Expire' : 'État' ?></small><?= $carteActive ? Vue::e($carte['expiration']) : ($carteExpiree ? 'Expirée' : 'Bloquée') ?></span>
        </div>
      </div>
      <p class="aide-cvv"><?= Vue::icone('cadenas', 14) ?>Le CVV n’est jamais affiché : seul le client le connaît.</p>
      <?php if ($etat !== 'CLOTURER' && !$carteExpiree): ?>
      <form class="sous-carte" method="post" action="<?= Vue::url('carte-etat') ?>">
        <?= Vue::champCsrf() ?>
        <input type="hidden" name="compte" value="<?= Vue::e($compte['numero']) ?>">
        <input type="hidden" name="etat" value="<?= $carteActive ? 'INACTIF' : 'ACTIF' ?>">
        <button class="bouton <?= $carteActive ? 'bouton-contour-danger' : '' ?>" <?= $carteActive ? 'data-confirmer="Bloquer cette carte ?"' : '' ?>><?= Vue::icone('cadenas', 16) ?><?= $carteActive ? 'Bloquer la carte' : 'Activer la carte' ?></button>
      </form>
      <?php endif; ?>
    <?php else: ?>
      <div class="vide vide-compact">
        <?= Vue::icone('carte', 28) ?>
        <p><b>Aucune carte associée</b></p>
        <?php if ($etat === 'ACTIF'): ?>
          <a class="bouton bouton-plein" href="<?= Vue::url('carte-nouveau', ['compte' => $compte['numero']]) ?>">Créer une carte</a>
        <?php else: ?><p>Le compte doit être actif pour recevoir une carte.</p><?php endif; ?>
      </div>
    <?php endif; ?>
    </div>
  </section>

  <section class="panneau">
    <div class="panneau-tete"><h2>Gestion du compte</h2></div>
    <div class="panneau-corps gestion">
      <?php if ($etat === 'ACTIF'): ?>
        <a class="bouton bouton-plein" href="<?= Vue::url('operations', ['compte' => $compte['numero']]) ?>"><?= Vue::icone('operations', 16) ?>Dépôt ou retrait</a>
      <?php else: ?>
        <p class="note-etat"><?= Vue::icone('info', 18) ?><span><?= $etat === 'GELER' ? 'Ce compte est gelé : les dépôts, les retraits et l’ajout de carte sont bloqués.' : 'Ce compte est clôturé et ne peut plus être modifié.' ?></span></p>
      <?php endif; ?>
      <?php foreach ($gestion as [$cible, $libelle, $visible, $confirmation, $classe]): if (!$visible) continue; ?>
        <form method="post" action="<?= Vue::url('compte-etat') ?>">
          <?= Vue::champCsrf() ?>
          <input type="hidden" name="compte" value="<?= Vue::e($compte['numero']) ?>">
          <input type="hidden" name="etat" value="<?= $cible ?>">
          <button class="bouton <?= $classe ?: 'bouton-contour' ?>" <?= $confirmation ? 'data-confirmer="' . Vue::e($confirmation) . '"' : '' ?>><?= Vue::e($libelle) ?></button>
        </form>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<section class="panneau">
  <div class="panneau-tete"><h2>Historique du compte</h2></div>
  <?php require __DIR__ . '/_table_transactions.php'; ?>
</section>
