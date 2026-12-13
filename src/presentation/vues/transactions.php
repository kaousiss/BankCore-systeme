<?php
$n = count($transactions);
$sousTitre = $n . ' mouvement' . ($n > 1 ? 's' : '') . ($filtresActifs ? ' correspondant aux filtres' : '') . ', du plus récent au plus ancien.';
?>
<section class="panneau">
  <div class="barre-outils">
    <form method="get" action="<?= Vue::e(Vue::script()) ?>" class="filtres" role="search">
      <input type="hidden" name="page" value="transactions">
      <span class="champ-icone"><?= Vue::icone('recherche', 18) ?>
        <input type="search" name="q" value="<?= Vue::e($q) ?>" placeholder="Numéro de compte ou motif" aria-label="Rechercher une transaction">
      </span>
      <label>Opération
        <select name="type"><?= Vue::options(['' => 'Toutes', 'DEPOT' => 'Dépôts', 'RETRAIT' => 'Retraits'], $type) ?></select>
      </label>
      <label>Du <input type="date" name="du" value="<?= Vue::e($du) ?>"></label>
      <label>Au <input type="date" name="au" value="<?= Vue::e($au) ?>"></label>
      <button class="bouton">Filtrer</button>
      <?php if ($filtresActifs): ?><a class="bouton bouton-discret" href="<?= Vue::url('transactions') ?>">Réinitialiser</a><?php endif; ?>
    </form>
  </div>
  <?php require __DIR__ . '/_table_transactions.php'; ?>
</section>
