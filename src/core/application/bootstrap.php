<?php
/***
 * Un seul fichier à inclure pour utiliser la couche application :
 *
 *     require_once __DIR__ . '/src/core/application/bootstrap.php';
 *
 * Il charge le domaine, les ports et BanqueUseCase.
 */
require_once __DIR__ . '/../domaine/exception/DomaineException.php';

foreach (glob(__DIR__ . '/../domaine/objetvaleur/*.php') ?: [] as $fichier) {
    require_once $fichier;
}
foreach (glob(__DIR__ . '/../domaine/entites/*.php') ?: [] as $fichier) {
    require_once $fichier;
}
foreach (glob(__DIR__ . '/../domaine/services/*.php') ?: [] as $fichier) {
    require_once $fichier;
}
foreach (glob(__DIR__ . '/ports/*.php') ?: [] as $fichier) {
    require_once $fichier;
}
require_once __DIR__ . '/BanqueUseCase.php';
