<?php
$sousTitre = 'Enregistrez un dépôt ou un retrait sur un compte actif.';
$actifs = array_values(array_filter($comptes, fn($c) => $c['etat'] === 'ACTIF'));
?>
<?php if (!$actifs): ?>
  <section class="panneau"><div class="vide">
    <?= Vue::icone('comptes', 28) ?>
    <p><b>Aucun compte actif</b></p><p>Les comptes gelés ou clôturés n’acceptent pas d’opération.</p>
    <a class="bouton bouton-plein" href="<?= Vue::url('compte-nouveau') ?>">Ouvrir un compte</a>
  </div></section>
<?php else: $choisi = Vue::ancien('compte') ?: Vue::e($compteChoisi); ?>
<div class="disposition-formulaire">
  <form method="post" class="panneau formulaire" id="form-operation" novalidate>
    <?= Vue::champCsrf() ?>
    <fieldset>
      <legend>Compte</legend>
      <label class="champ">Compte à mouvementer
        <select name="compte" id="choix-compte" required>
          <option value="">Choisir un compte</option>
          <?php foreach ($actifs as $c): ?>
            <option value="<?= Vue::e($c['numero']) ?>" data-solde="<?= (int)$c['solde'] ?>" data-client="<?= Vue::e($c['clientNom']) ?>" data-type="<?= Vue::e(Vue::typeCompte($c['type'])) ?>" <?= $choisi === Vue::e($c['numero']) ? 'selected' : '' ?>><?= Vue::e($c['numero']) ?> – <?= Vue::e($c['clientNom']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </fieldset>
    <fieldset>
      <legend>Opération</legend>
      <div class="<?= Vue::$saisieMotif ? 'deux' : '' ?>">
        <label class="champ">Montant en FCFA
          <input name="montant" inputmode="numeric" value="<?= Vue::ancien('montant') ?>" autocomplete="off" required>
          <span class="aide">Entre <?= Vue::fcfaMontant(BanqueServiceInterface::MONTANT_MIN) ?> et <?= Vue::fcfaMontant(BanqueServiceInterface::MONTANT_MAX) ?> FCFA.</span>
        </label>
        <?php if (Vue::$saisieMotif): ?>
        <label class="champ">Motif
          <input name="motif" value="<?= Vue::ancien('motif') ?>" autocomplete="off" placeholder="Facultatif">
        </label>
        <?php endif; ?>
      </div>
    </fieldset>
    <div class="pied-formulaire">
      <button class="bouton bouton-contour" formaction="<?= Vue::url('retrait') ?>"><?= Vue::icone('retrait', 16) ?>Retirer</button>
      <button class="bouton bouton-plein" formaction="<?= Vue::url('depot') ?>"><?= Vue::icone('depot', 16) ?>Déposer</button>
    </div>
  </form>
  <aside class="note" id="resume-compte" aria-live="polite">
    <?= Vue::icone('comptes', 20) ?>
    <h2>Compte sélectionné</h2>
    <p class="discret" data-vide>Choisissez un compte pour voir son solde.</p>
    <div hidden data-resume>
      <p class="resume-solde"><span data-solde></span></p>
      <p><span data-client></span><br><span class="discret" data-type></span></p>
    </div>
  </aside>
</div>
<?php endif; ?>
