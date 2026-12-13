<?php
$menu = [
    'accueil'      => ['Tableau de bord', 'tableau'],
    'clients'      => ['Clients', 'clients'],
    'comptes'      => ['Comptes', 'comptes'],
    'cartes'       => ['Cartes', 'carte'],
    'operations'   => ['Dépôt et retrait', 'operations'],
    'transactions' => ['Transactions', 'transactions'],
];
// Les sous-pages restent rattachées à leur rubrique dans le menu.
$parent = ['client-nouveau' => 'clients', 'compte-nouveau' => 'comptes', 'compte' => 'comptes', 'carte-nouveau' => 'cartes'];
$courant = $_GET['page'] ?? 'accueil';
$courant = $parent[$courant] ?? $courant;
$sousTitre = $sousTitre ?? '';
$entete = $entete ?? '';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= Vue::e($titre) ?> – Banque</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="assets/style.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>
<div class="app">
  <aside class="menu">
    <div class="marque">
      <span class="logo" aria-hidden="true"><?= Vue::icone('comptes', 20) ?></span>
      <span><b>Banque</b><small>Espace conseiller</small></span>
    </div>
    <nav aria-label="Navigation principale">
      <?php foreach ($menu as $page => [$libelle, $icone]): ?>
        <a href="<?= Vue::url($page) ?>" <?= $courant === $page ? 'class="actif" aria-current="page"' : '' ?>>
          <?= Vue::icone($icone) ?><span><?= Vue::e($libelle) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <a class="bouton bouton-plein menu-action" href="<?= Vue::url('client-nouveau') ?>"><?= Vue::icone('plus', 16) ?>Nouveau client</a>
    <div class="session">
      <span class="avatar av-session"><?= Vue::icone('utilisateur', 16) ?></span>
      <span class="session-nom"><b><?= Vue::e(ucfirst(Authentification::utilisateur() ?: 'Conseiller')) ?></b><small>Conseiller clientèle</small></span>
      <form method="post" action="<?= Vue::url('deconnexion') ?>">
        <?= Vue::champCsrf() ?>
        <button class="bouton-icone" title="Se déconnecter" aria-label="Se déconnecter"><?= Vue::icone('sortie', 18) ?></button>
      </form>
    </div>
  </aside>
  <main id="contenu">
    <?php if (Vue::$bandeau): ?>
      <div class="bandeau-demo" role="note"><?= Vue::icone('info', 18) ?><span><?= Vue::$bandeau ?></span></div>
    <?php endif; ?>
    <header class="entete-page">
      <div>
        <h1><?= Vue::e($titre) ?></h1>
        <?php if ($sousTitre): ?><p class="sous-titre"><?= $sousTitre ?></p><?php endif; ?>
      </div>
      <?php if ($entete): ?><div class="entete-actions"><?= $entete ?></div><?php endif; ?>
    </header>
    <?php foreach ($flashs as $f): ?>
      <div class="alerte alerte-<?= Vue::e($f['type']) ?>" role="<?= $f['type'] === 'erreur' ? 'alert' : 'status' ?>">
        <?= Vue::icone($f['type'] === 'erreur' ? 'erreur' : 'succes', 20) ?><span><?= Vue::e($f['message']) ?>
          <?php if (!empty($f['detail']) && defined('BANQUE_DEBUG') && BANQUE_DEBUG): ?>
            <small class="detail-technique">Détail technique : <?= Vue::e($f['detail']) ?></small>
          <?php endif; ?>
        </span>
      </div>
    <?php endforeach; ?>
    <?= $contenu ?>
  </main>
</div>
</body>
</html>
