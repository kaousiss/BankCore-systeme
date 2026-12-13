<?php
$sousTitre = 'Choisissez le titulaire et le type de compte. Le compte démarre à 0 : l’argent arrive par un dépôt.';
$descriptions = [
    'COURANT' => 'Pour les opérations du quotidien.',
    'EPARGNE' => 'Pour mettre de l’argent de côté.',
    'INVESTISSEMENT' => 'Pour les placements à long terme.',
];
?>
<?php if (!$clients): ?>
  <section class="panneau"><div class="vide">
    <?= Vue::icone('clients', 28) ?>
    <p><b>Aucun client</b></p><p>Un compte est toujours ouvert pour un client existant.</p>
    <a class="bouton bouton-plein" href="<?= Vue::url('client-nouveau') ?>">Créer un client</a>
  </div></section>
<?php else: $choisi = (int)(Vue::ancien('client') ?: $clientPreselectionne); ?>
<div class="disposition-formulaire">
  <form method="post" action="<?= Vue::url('compte-nouveau') ?>" class="panneau formulaire" novalidate>
    <?= Vue::champCsrf() ?>
    <fieldset>
      <legend>Titulaire</legend>
      <label class="champ">Client
        <select name="client" required>
          <option value="">Choisir un client</option>
          <?php foreach ($clients as $c): if ($c['statut'] !== 'ACTIF') continue; $plein = $c['nbComptes'] >= BanqueServiceInterface::MAX_COMPTES; ?>
            <option value="<?= (int)$c['id'] ?>" <?= $plein ? 'disabled' : '' ?> <?= $choisi === (int)$c['id'] && !$plein ? 'selected' : '' ?>><?= Vue::e($c['nom']) ?> (<?= (int)$c['nbComptes'] ?> compte<?= $c['nbComptes'] > 1 ? 's' : '' ?><?= $plein ? ', limite atteinte' : '' ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
    </fieldset>
    <fieldset>
      <legend>Type de compte</legend>
      <div class="choix-cartes">
        <?php foreach ($types as $t): ?>
          <label class="choix-carte">
            <input type="radio" name="type" value="<?= Vue::e($t) ?>" <?= (Vue::ancien('type', 'COURANT') === $t) ? 'checked' : '' ?>>
            <span><b><?= Vue::e(Vue::typeCompte($t)) ?></b><small><?= Vue::e($descriptions[$t] ?? '') ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="pied-formulaire">
      <a class="bouton bouton-discret" href="<?= Vue::url('comptes') ?>">Annuler</a>
      <button class="bouton bouton-plein">Ouvrir le compte</button>
    </div>
  </form>
  <aside class="note">
    <?= Vue::icone('info', 20) ?>
    <h2>À savoir</h2>
    <p>Un client peut détenir jusqu’à <?= BanqueServiceInterface::MAX_COMPTES ?> comptes, de types différents. Les comptes clôturés ne comptent plus.</p>
    <p>Les clients suspendus n’apparaissent pas dans la liste.</p>
  </aside>
</div>
<?php endif; ?>
