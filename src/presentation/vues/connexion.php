<section class="carte-connexion" aria-labelledby="titre-connexion">
  <div class="marque marque-connexion">
    <span class="logo" aria-hidden="true"><?= Vue::icone('comptes', 20) ?></span>
    <span><b>Banque</b><small>Espace conseiller</small></span>
  </div>
  <h1 id="titre-connexion">Connexion</h1>
  <p class="sous-titre">Entrez votre nom d’utilisateur et votre mot de passe pour accéder au système.</p>

  <?php foreach ($flashs as $f): ?>
    <div class="alerte alerte-<?= Vue::e($f['type']) ?>" role="<?= $f['type'] === 'erreur' ? 'alert' : 'status' ?>">
      <?= Vue::icone($f['type'] === 'erreur' ? 'erreur' : 'succes', 20) ?><span><?= Vue::e($f['message']) ?></span>
    </div>
  <?php endforeach; ?>

  <form method="post" action="<?= Vue::url('connexion') ?>" class="formulaire-connexion" autocomplete="on">
    <?= Vue::champCsrf() ?>
    <label class="champ">Nom d’utilisateur
      <input name="nom" value="<?= Vue::ancien('nom') ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
    </label>
    <label class="champ">Mot de passe
      <span class="champ-mdp">
        <input type="password" name="motdepasse" autocomplete="current-password" required>
        <button type="button" class="oeil" data-voir-mdp aria-pressed="false" aria-label="Afficher le mot de passe" title="Afficher le mot de passe">
          <span class="oeil-ferme"><?= Vue::icone('oeil', 20) ?></span>
          <span class="oeil-ouvert"><?= Vue::icone('oeil-barre', 20) ?></span>
        </button>
      </span>
    </label>
    <button class="bouton bouton-plein bouton-large">Se connecter</button>
  </form>
</section>
