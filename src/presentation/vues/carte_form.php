<?php
$sousTitre = 'Choisissez le compte à équiper : la banque fabrique le numéro et le code de la carte.';
$choisi = Vue::ancien('compte') ?: Vue::e($compteChoisi);
?>
<?php if (!$eligibles): ?>
  <section class="panneau"><div class="vide">
    <?= Vue::icone('carte', 28) ?>
    <p><b>Aucun compte disponible</b></p><p>Une carte se crée pour un compte actif qui n’en a pas encore.</p>
    <a class="bouton bouton-plein" href="<?= Vue::url('compte-nouveau') ?>">Ouvrir un compte</a>
  </div></section>
<?php else: ?>
<div class="disposition-formulaire">
  <form method="post" action="<?= Vue::url('carte-nouveau') ?>" class="panneau formulaire" novalidate autocomplete="off">
    <?= Vue::champCsrf() ?>
    <fieldset>
      <legend>Compte</legend>
      <label class="champ">Compte à équiper
        <select name="compte" required>
          <option value="">Choisir un compte</option>
          <?php foreach ($eligibles as $c): ?>
            <option value="<?= Vue::e($c['numero']) ?>" <?= $choisi === Vue::e($c['numero']) ? 'selected' : '' ?>><?= Vue::e($c['numero']) ?> – <?= Vue::e($c['clientNom']) ?> (<?= Vue::e(Vue::typeCompte($c['type'])) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
    </fieldset>
    <div class="pied-formulaire">
      <a class="bouton bouton-discret" href="<?= Vue::url('cartes') ?>">Annuler</a>
      <button class="bouton bouton-plein">Émettre la carte</button>
    </div>
  </form>
  <aside class="note">
    <?= Vue::icone('cadenas', 20) ?>
    <h2>À savoir</h2>
    <p>Un compte n’a qu’une seule carte, et il doit être actif.</p>
    <p>Comme dans une vraie banque, le numéro et le CVV sont générés par la banque, pas saisis par le conseiller. Le CVV n’est jamais affiché.</p>
    <p>La carte est valable deux ans.</p>
  </aside>
</div>
<?php endif; ?>
