<?php if (!$transactions): ?>
  <div class="vide">
    <?= Vue::icone('transactions', 28) ?>
    <?php if (!empty($filtresActifs)): ?>
      <p><b>Aucune transaction ne correspond aux filtres</b></p>
      <a class="bouton" href="<?= Vue::url('transactions') ?>">Réinitialiser les filtres</a>
    <?php else: ?>
      <p><b>Aucune transaction pour le moment</b></p>
      <p>Les dépôts et retraits apparaîtront ici dès le premier mouvement.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
<div class="tableau-enveloppe"><table>
  <thead><tr><th>Date</th><th>Compte</th><th>Opération</th><th>Motif</th><th class="num">Montant</th></tr></thead>
  <tbody>
  <?php foreach ($transactions as $t): $depot = $t['type'] === 'DEPOT'; ?>
    <tr>
      <td class="discret"><?= Vue::e(Vue::dateFr($t['date'])) ?> <span class="heure"><?= Vue::e(substr($t['date'], 11, 5)) ?></span></td>
      <td><a class="numero" href="<?= Vue::url('compte', ['numero' => $t['numeroCompte']]) ?>"><?= Vue::e($t['numeroCompte']) ?></a></td>
      <td><span class="operation <?= $depot ? 'depot' : 'retrait' ?>"><span class="puce-op"><?= Vue::icone($depot ? 'depot' : 'retrait', 14) ?></span><?= $depot ? 'Dépôt' : 'Retrait' ?></span></td>
      <td><?= Vue::e($t['motif']) ?></td>
      <td class="num montant <?= $depot ? 'plus' : 'moins' ?>"><?= $depot ? '+' : '−' ?><?= Vue::fcfa($t['montant']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
