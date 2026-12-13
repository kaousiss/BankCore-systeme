<?php
$sousTitre = 'Renseignez les informations du client. Il doit avoir au moins 18 ans.';
$maxNaissance = (new DateTime('-18 years'))->format('Y-m-d');
?>
<div class="disposition-formulaire">
  <form method="post" action="<?= Vue::url('client-nouveau') ?>" class="panneau formulaire" novalidate>
    <?= Vue::champCsrf() ?>
    <fieldset>
      <legend>Identité</legend>
      <label class="champ">Nom complet
        <input name="nom" value="<?= Vue::ancien('nom') ?>" autocomplete="off" required autofocus>
      </label>
      <label class="champ">Date de naissance
        <input type="date" name="dateNaissance" id="naissance" max="<?= $maxNaissance ?>" value="<?= Vue::ancien('dateNaissance') ?>" required>
        <span class="aide" id="aide-age">Le client doit avoir 18 ans révolus.</span>
      </label>
    </fieldset>
    <fieldset>
      <legend>Contact</legend>
      <div class="deux">
        <label class="champ">Email
          <input type="email" name="email" value="<?= Vue::ancien('email') ?>" autocomplete="off" required>
        </label>
        <label class="champ">Téléphone
          <input name="telephone" inputmode="numeric" placeholder="70123456" value="<?= Vue::ancien('telephone') ?>" autocomplete="off" required>
          <span class="aide">8 à 10 chiffres, sans espace.</span>
        </label>
      </div>
      <label class="champ">Adresse
        <input name="adresse" value="<?= Vue::ancien('adresse') ?>" autocomplete="off" required>
      </label>
    </fieldset>
    <div class="pied-formulaire">
      <a class="bouton bouton-discret" href="<?= Vue::url('clients') ?>">Annuler</a>
      <button class="bouton bouton-plein">Enregistrer le client</button>
    </div>
  </form>
  <aside class="note">
    <?= Vue::icone('info', 20) ?>
    <h2>Après l’enregistrement</h2>
    <p>Vous pourrez ouvrir un ou plusieurs comptes pour ce client : courant, épargne ou investissement.</p>
    <p>Une carte bancaire peut ensuite être associée à chaque compte.</p>
  </aside>
</div>
