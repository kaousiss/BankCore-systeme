<?php
/**
 * Comptes autorisés à entrer dans le système : nom d'utilisateur => empreinte du mot de passe.
 * Il n'y a pas d'inscription : un conseiller est ajouté ici, par l'administrateur.
 *
 * Compte fourni :  conseiller  /  Banque@2026   (à changer avant la soutenance)
 *
 * Fabriquer l'empreinte d'un nouveau mot de passe (ne jamais écrire le mot de passe en clair ici) :
 *     php -r "echo password_hash('MonMotDePasse', PASSWORD_DEFAULT);"
 */
return [
    'conseiller' => '$2y$10$PB3icTTAiwUoJ.xu1plX5eSx2uaOOEqe0Ry.z75CHpSOwTs9fh/0K',
];
