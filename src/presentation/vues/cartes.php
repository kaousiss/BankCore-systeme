<?php
$filtresActifs = ($q . $etat . $type) !== '';
$n = count($cartes);
$sousTitre = $n . ' carte' . ($n > 1 ? 's' : '') . ($filtresActifs ? ' correspondant aux filtres.' : ' émise' . ($n > 1 ? 's' : '') . '.');
$entete = '<a class="bouton bouton-plein" href="' . Vue::url('carte-nouveau') . '">' . Vue::icone('plus', 16) . 'Créer une carte</a>';
?>
<section class="panneau">
  <div class="barre-outils">
    <form method="get" action="<?= Vue::e(Vue::script()) ?>" class="filtres" role="search">
      <input type="hidden" name="page" value="cartes">
      <span class="champ-icone"><?= Vue::icone('recherche', 18) ?>
        <input type="search" name="q" value="<?= Vue::e($q) ?>" placeholder="Titulaire, compte ou numéro de carte" aria-label="Rechercher une carte">
      </span>
      <label>État de la carte
        <select name="etat"><?= Vue::options(['' => 'Tous', 'ACTIF' => 'Active', 'INACTIF' => 'Bloquée', 'EXPIREE' => 'Expirée'], $etat) ?></select>
      </label>
      <label>Type de compte
        <select name="type"><?= Vue::options(['' => 'Tous', 'COURANT' => 'Courant', 'EPARGNE' => 'Épargne', 'INVESTISSEMENT' => 'Investissement'], $type) ?></select>
      </label>
      <button class="bouton">Filtrer</button>
      <?php if ($filtresActifs): ?><a class="bouton bouton-discret" href="<?= Vue::url('cartes') ?>">Réinitialiser</a><?php endif; ?>
    </form>
  </div>
<?php if (!$cartes): ?>
  <div class="vide">
    <?= Vue::icone('carte', 28) ?>
    <?php if ($total > 0): ?>
      <p><b>Aucune carte ne correspond aux filtres</b></p>
    <?php else: ?>
      <p><b>Aucune carte émise pour le moment</b></p><p>Créez la carte d’un compte actif.</p>
      <a class="bouton bouton-plein" href="<?= Vue::url('carte-nouveau') ?>">Créer une carte</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="tableau-enveloppe"><table>
    <thead><tr><th>Carte</th><th>Titulaire</th><th>Compte</th><th>Type</th><th>Expiration</th><th>État</th></tr></thead>
    <tbody>
    <?php foreach ($cartes as $c): $k = $c['carte']; ?>
      <tr class="ligne-lien" data-href="<?= Vue::e(Vue::url('compte', ['numero' => $c['numero']])) ?>">
        <td><span class="carte-mini <?= $k['etat'] === 'ACTIF' ? '' : 'bloquee' ?>"><?= Vue::icone('carte', 16) ?><?= Vue::e(str_replace('*', '•', $k['numeroMasque'])) ?></span></td>
        <td><div class="identite"><span class="avatar petit <?= Vue::teinte($c['clientNom']) ?>"><?= Vue::e(Vue::initiales($c['clientNom'])) ?></span><?= Vue::e($c['clientNom']) ?></div></td>
        <td><a class="numero" href="<?= Vue::url('compte', ['numero' => $c['numero']]) ?>"><?= Vue::e($c['numero']) ?></a></td>
        <td><?= Vue::e(Vue::typeCompte($c['type'])) ?></td>
        <td><?= Vue::e($k['expiration']) ?></td>
        <td><?= Vue::pastilleCarte($k['etat']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="pied-liste"><?= Vue::icone('cadenas', 14) ?>Le CVV n’est jamais affiché : seul le client le connaît. Cliquez sur une ligne pour ouvrir le profil du compte.</p>
<?php endif; ?>
</section>
