<?php
$filtresActifs = ($q . $type . $etat . $carte) !== '';
$n = count($comptes);
$sousTitre = $n . ' compte' . ($n > 1 ? 's' : '') . ($filtresActifs ? ' correspondant aux filtres' : '') . ($filtre ? ' pour ce client.' : ($filtresActifs ? '.' : ' au total.'));
$entete = '<a class="bouton bouton-plein" href="' . Vue::url('compte-nouveau', $filtre ? ['client' => $filtre] : []) . '">' . Vue::icone('plus', 16) . 'Ouvrir un compte</a>';
?>
<?php if ($filtre): ?><p class="filtre-actif">Filtré sur un client. <a href="<?= Vue::url('comptes') ?>">Afficher tous les comptes</a></p><?php endif; ?>
<section class="panneau">
  <div class="barre-outils">
    <form method="get" action="<?= Vue::e(Vue::script()) ?>" class="filtres" role="search">
      <input type="hidden" name="page" value="comptes">
      <?php if ($filtre): ?><input type="hidden" name="client" value="<?= (int)$filtre ?>"><?php endif; ?>
      <span class="champ-icone"><?= Vue::icone('recherche', 18) ?>
        <input type="search" name="q" value="<?= Vue::e($q) ?>" placeholder="Numéro de compte ou titulaire" aria-label="Rechercher un compte">
      </span>
      <label>Type
        <select name="type"><?= Vue::options(['' => 'Tous', 'COURANT' => 'Courant', 'EPARGNE' => 'Épargne', 'INVESTISSEMENT' => 'Investissement'], $type) ?></select>
      </label>
      <label>État
        <select name="etat"><?= Vue::options(['' => 'Tous', 'ACTIF' => 'Actif', 'GELER' => 'Gelé', 'CLOTURER' => 'Clôturé'], $etat) ?></select>
      </label>
      <label>Carte
        <select name="carte"><?= Vue::options(['' => 'Toutes', 'avec' => 'Avec carte', 'sans' => 'Sans carte'], $carte) ?></select>
      </label>
      <button class="bouton">Filtrer</button>
      <?php if ($filtresActifs): ?><a class="bouton bouton-discret" href="<?= Vue::url('comptes', $filtre ? ['client' => $filtre] : []) ?>">Réinitialiser</a><?php endif; ?>
    </form>
  </div>
<?php if (!$comptes): ?>
  <div class="vide">
    <?= Vue::icone('comptes', 28) ?>
    <?php if ($filtresActifs): ?>
      <p><b>Aucun compte ne correspond aux filtres</b></p>
    <?php else: ?>
      <p><b>Aucun compte</b></p><p>Ouvrez un compte pour un client existant.</p>
      <a class="bouton bouton-plein" href="<?= Vue::url('compte-nouveau') ?>">Ouvrir un compte</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="tableau-enveloppe"><table>
    <thead><tr><th>Compte</th><th>Titulaire</th><th>Type</th><th>État</th><th>Carte</th><th class="num">Solde</th></tr></thead>
    <tbody>
    <?php foreach ($comptes as $c): ?>
      <tr class="ligne-lien" data-href="<?= Vue::e(Vue::url('compte', ['numero' => $c['numero']])) ?>">
        <td><a class="numero" href="<?= Vue::url('compte', ['numero' => $c['numero']]) ?>"><?= Vue::e($c['numero']) ?></a></td>
        <td><div class="identite"><span class="avatar petit <?= Vue::teinte($c['clientNom']) ?>"><?= Vue::e(Vue::initiales($c['clientNom'])) ?></span><?= Vue::e($c['clientNom']) ?></div></td>
        <td><?= Vue::e(Vue::typeCompte($c['type'])) ?></td>
        <td><?= Vue::pastilleCompte($c['etat']) ?></td>
        <td><?php if ($c['carte']): ?><span class="carte-mini <?= $c['carte']['etat'] === 'ACTIF' ? '' : 'bloquee' ?>"><?= Vue::icone('carte', 16) ?>•••• <?= Vue::e(substr($c['carte']['numeroMasque'], -4)) ?></span><?php else: ?><span class="discret">Aucune</span><?php endif; ?></td>
        <td class="num montant"><?= Vue::fcfa($c['solde']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
