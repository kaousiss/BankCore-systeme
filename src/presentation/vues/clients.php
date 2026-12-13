<?php
$filtresActifs = ($q . $statut) !== '';
$n = count($clients);
$sousTitre = $n . ' client' . ($n > 1 ? 's' : '') . ($filtresActifs ? ' correspondant aux filtres.' : ' enregistré' . ($n > 1 ? 's' : '') . '.');
$entete = '<a class="bouton bouton-plein" href="' . Vue::url('client-nouveau') . '">' . Vue::icone('plus', 16) . 'Nouveau client</a>';
?>
<section class="panneau">
  <div class="barre-outils">
    <form method="get" action="<?= Vue::e(Vue::script()) ?>" class="filtres" role="search">
      <input type="hidden" name="page" value="clients">
      <span class="champ-icone"><?= Vue::icone('recherche', 18) ?>
        <input type="search" name="q" value="<?= Vue::e($q) ?>" placeholder="Nom, email ou téléphone" aria-label="Rechercher un client">
      </span>
      <label>Statut
        <select name="statut"><?= Vue::options(['' => 'Tous', 'ACTIF' => 'Actifs', 'SUSPENDU' => 'Suspendus'], $statut) ?></select>
      </label>
      <button class="bouton">Filtrer</button>
      <?php if ($filtresActifs): ?><a class="bouton bouton-discret" href="<?= Vue::url('clients') ?>">Réinitialiser</a><?php endif; ?>
    </form>
  </div>
<?php if (!$clients): ?>
  <div class="vide">
    <?= Vue::icone('clients', 28) ?>
    <?php if ($filtresActifs): ?>
      <p><b>Aucun client ne correspond aux filtres</b></p><p>Vérifiez l’orthographe ou essayez avec le téléphone.</p>
    <?php else: ?>
      <p><b>Aucun client pour le moment</b></p><p>Commencez par enregistrer le premier client.</p>
      <a class="bouton bouton-plein" href="<?= Vue::url('client-nouveau') ?>">Créer un client</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="tableau-enveloppe"><table>
    <thead><tr><th>Client</th><th>Téléphone</th><th>Naissance</th><th>Statut</th><th class="num">Comptes</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($clients as $c): $actif = $c['statut'] === 'ACTIF'; ?>
      <tr>
        <td>
          <div class="identite">
            <span class="avatar <?= Vue::teinte($c['nom']) ?>"><?= Vue::e(Vue::initiales($c['nom'])) ?></span>
            <div><b><?= Vue::e($c['nom']) ?></b><small><?= Vue::e($c['email']) ?></small></div>
          </div>
        </td>
        <td><?= Vue::e($c['telephone']) ?></td>
        <td><?= Vue::e(Vue::dateFr($c['dateNaissance'])) ?><span class="age"><?= Vue::age($c['dateNaissance']) ?> ans</span></td>
        <td><?= Vue::pastille($actif ? 'Actif' : 'Suspendu', $actif ? 'ok' : 'bad') ?></td>
        <td class="num"><a href="<?= Vue::url('comptes', ['client' => $c['id']]) ?>"><?= (int)$c['nbComptes'] ?></a></td>
        <td class="droite">
          <div class="actions-ligne">
            <?php if ($actif): ?><a class="bouton bouton-petit" href="<?= Vue::url('compte-nouveau', ['client' => $c['id']]) ?>">Ouvrir un compte</a><?php endif; ?>
            <form class="en-ligne" method="post" action="<?= Vue::url('client-statut') ?>">
              <?= Vue::champCsrf() ?>
              <input type="hidden" name="client" value="<?= (int)$c['id'] ?>">
              <input type="hidden" name="statut" value="<?= $actif ? 'SUSPENDU' : 'ACTIF' ?>">
              <button class="bouton bouton-petit <?= $actif ? 'bouton-discret' : '' ?>" <?= $actif ? 'data-confirmer="Suspendre ce client ? Il ne pourra plus ouvrir de compte."' : '' ?>><?= $actif ? 'Suspendre' : 'Réactiver' ?></button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
