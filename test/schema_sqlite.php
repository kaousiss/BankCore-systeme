<?php
/**
 * Schéma SQLite équivalent à src/infrastructure/bdd/schema.sql, UNIQUEMENT pour tester sans serveur MySQL.
 * Mêmes valeurs d'ENUM, mêmes CHECK, mêmes longueurs que schema.sql.
 */
function schemaSqlite(): string
{
    $etatCompte = "'ACTIF','GELER','CLOTURER'";
    $longueurCarte = 20;   // CHAR(20) dans le schéma actuel (le format xxxx-xxxx-xxxx-xxxx fait 19 caractères)
    return "
    CREATE TABLE client (
        id_client INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
        telephone TEXT NOT NULL UNIQUE, adresse TEXT NOT NULL, date_naissance TEXT NOT NULL,
        nb_compte INTEGER NOT NULL DEFAULT 0, statut TEXT NOT NULL DEFAULT 'ACTIF' CHECK (statut IN ('ACTIF','SUSPENDU')),
        motif TEXT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CHECK (nb_compte >= 0 AND nb_compte <= 5));
    CREATE TABLE compte (
        id_compte INTEGER PRIMARY KEY AUTOINCREMENT, id_client INTEGER NOT NULL REFERENCES client(id_client),
        numero_compte TEXT NOT NULL UNIQUE, solde INTEGER NOT NULL DEFAULT 0 CHECK (solde >= 0),
        type_compte TEXT NOT NULL DEFAULT 'COURANT' CHECK (type_compte IN ('COURANT','EPARGNE','INVESTISSEMENT')),
        etat TEXT NOT NULL DEFAULT 'ACTIF' CHECK (etat IN ($etatCompte)),
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE carte_bancaire (
        id_carte INTEGER PRIMARY KEY AUTOINCREMENT, id_compte INTEGER NOT NULL UNIQUE REFERENCES compte(id_compte),
        numero_carte TEXT NOT NULL UNIQUE CHECK (length(numero_carte) <= $longueurCarte),
        date_expiration TEXT NOT NULL, ccv TEXT NOT NULL,
        etat TEXT NOT NULL DEFAULT 'ACTIVE' CHECK (etat IN ('ACTIVE','INACTIVE','EXPIREE')),
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE `transaction` (
        id_transaction INTEGER PRIMARY KEY AUTOINCREMENT, id_compte INTEGER NOT NULL REFERENCES compte(id_compte),
        id_carte INTEGER NULL REFERENCES carte_bancaire(id_carte),
        type_transaction TEXT NOT NULL CHECK (type_transaction IN ('DEPOT','RETRAIT')),
        montant INTEGER NOT NULL, motif TEXT NULL, date_transaction TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CHECK ((type_transaction = 'DEPOT' AND montant >= 2000 AND montant <= 10000000)
            OR (type_transaction = 'RETRAIT' AND montant >= 2000 AND montant <= 1000000)));
    ";
}
