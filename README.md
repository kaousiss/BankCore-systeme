# Système bancaire — application pour conseiller clientèle

Projet de **conception DDD** (module Analyse et conception DDD, TechnoLAB-ISTA Bamako).
Un conseiller clientèle crée des clients et des comptes, enregistre des dépôts et des retraits, et associe une carte bancaire à un compte.

## Fonctionnalités
- **Connexion** du conseiller (nom et mot de passe, œil pour afficher ou masquer le mot de passe).
- **Clients** : création (18 ans révolus exigés), recherche, suspension et réactivation.
- **Comptes** : ouverture d'un compte courant, épargne ou investissement (5 comptes ouverts au plus par client), gel, réactivation, clôture.
- **Dépôt et retrait** de 5 000 à 5 000 000 FCFA, avec contrôle du solde.
- **Cartes** : une carte par compte, numéro et CVV générés par la banque, blocage et réactivation. Le CVV n'est jamais affiché.
- **Tableau de bord** et **historique** des transactions.

## Lancer le projet (Windows, XAMPP)
Prérequis : XAMPP (PHP 8.1 ou plus, MySQL).

1. Démarrer **MySQL** dans le panneau XAMPP (et Apache pour utiliser phpMyAdmin).
2. Dans phpMyAdmin, onglet **Importer**, importer `src/infrastructure/bdd/schema.sql`
   (il crée la base `systeme_bancaire` et ses tables ; si elle existe déjà, la supprimer d'abord :
   `DROP DATABASE IF EXISTS systeme_bancaire;`).
3. Ouvrir un terminal dans ce dossier et lancer :

       C:\xampp\php\php.exe -S localhost:8000 -t public

4. Ouvrir http://localhost:8000 et se connecter :

       nom d'utilisateur : conseiller
       mot de passe      : Banque@2026

La connexion à la base utilise `root` sans mot de passe (réglage par défaut de XAMPP) ; voir `src/infrastructure/bdd/ConnexionPDO.php`.
Si la base n'est pas joignable, un bandeau jaune « Mode démonstration » le signale et l'interface fonctionne sur des données fictives.

## Architecture (DDD, 4 couches)

    src/
      core/
        domaine/          entités, objets valeur, services de domaine, exceptions (règles métier)
        application/      BanqueUseCase (cas d'usage) et ports (interfaces des dépôts)
      infrastructure/     dépôts PDO/MySQL, Unit of Work, lectures, composition, schema.sql
      presentation/       contrôleur, vues, authentification, adaptateurs vers l'application
    public/               point d'entrée (index.php), CSS et JavaScript
    tests/  test/         tests automatiques

La présentation ne contient aucune règle métier : elle valide la forme des champs, appelle l'application et affiche le résultat.
Les règles (majorité, bornes des montants, solde suffisant, une carte par compte…) sont dans le domaine et l'application.

- `presentation/adaptateurs/CasUsageApplication.php` branche l'interface sur `BanqueUseCase`.
- `presentation/adaptateurs/EmetteurCarte.php` fabrique le numéro (clé de Luhn) et le CVV d'une carte.
- `presentation/pont_provisoire/` : complément temporaire pour les actions que `BanqueUseCase` ne propose pas encore
  (suspendre un client, geler ou clôturer un compte, réactiver une carte).
- `presentation/provisoire/` : service de démonstration (données fictives) utilisé quand la base est injoignable.

## Tests
    php tests/contrat.php simule     # contrat de la présentation, sans base
    php tests/contrat.php sqlite     # pile complète sur SQLite, sans MySQL
    php tests/contrat.php mysql      # pile complète sur la vraie base (écrit des données)

## Changer le mot de passe du conseiller
Les comptes sont dans `src/presentation/acces.php` (mots de passe hachés). Pour en fabriquer un :

    php -r "echo password_hash('MonMotDePasse', PASSWORD_DEFAULT);"
