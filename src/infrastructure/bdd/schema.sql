CREATE DATABASE IF NOT EXISTS systeme_bancaire
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE systeme_bancaire;

-- ==========================================================
-- 1. TABLE : client
-- ==========================================================
CREATE TABLE client (
    id_client INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    telephone VARCHAR(30) NOT NULL UNIQUE,
    adresse VARCHAR(255) NOT NULL,
    date_naissance DATE NOT NULL,
    nb_compte INT NOT NULL DEFAULT 0,
    statut ENUM('ACTIF', 'SUSPENDU') NOT NULL DEFAULT 'ACTIF',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_client_nb_compte CHECK (nb_compte >= 0 AND nb_compte <= 5)
) ENGINE=InnoDB;

-- ==========================================================
-- 2. TABLE : compte
-- ==========================================================
CREATE TABLE compte (
    id_compte INT AUTO_INCREMENT PRIMARY KEY,
    id_client INT NOT NULL,
    numero_compte VARCHAR(34) NOT NULL UNIQUE,
    solde INT NOT NULL DEFAULT 0,
    type_compte ENUM('COURANT', 'EPARGNE', 'INVESTISSEMENT') NOT NULL DEFAULT 'COURANT',
    etat ENUM('ACTIF', 'GELER', 'CLOTURER') NOT NULL DEFAULT 'ACTIF',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_compte_client
        FOREIGN KEY (id_client) REFERENCES client(id_client)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT chk_compte_solde CHECK (solde >= 0),
    INDEX idx_compte_client_etat (id_client, etat)
) ENGINE=InnoDB;

-- ==========================================================
-- 3. TABLE : carte_bancaire
-- ==========================================================
CREATE TABLE carte_bancaire (
    id_carte INT AUTO_INCREMENT PRIMARY KEY,
    id_compte INT NOT NULL UNIQUE, -- Cardinalité 0..1 par compte
    numero_carte CHAR(20) NOT NULL UNIQUE,
    date_expiration DATE NOT NULL,
    ccv VARCHAR(3) NOT NULL,
    etat ENUM('ACTIVE', 'INACTIVE', 'EXPIREE') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_carte_compte
        FOREIGN KEY (id_compte) REFERENCES compte(id_compte)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- 4. TABLE : transaction (immuable)
-- ==========================================================
CREATE TABLE `transaction` (
    id_transaction INT AUTO_INCREMENT PRIMARY KEY,
    id_compte INT NOT NULL,
    id_carte INT NULL, -- NULL autorisé si l'opération est faite sans carte
    type_transaction ENUM('DEPOT', 'RETRAIT') NOT NULL,
    montant INT NOT NULL,
    motif VARCHAR(100) NULL,
    date_transaction DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_transaction_compte
        FOREIGN KEY (id_compte) REFERENCES compte(id_compte)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_transaction_carte
        FOREIGN KEY (id_carte) REFERENCES carte_bancaire(id_carte)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT chk_transaction_montant CHECK (
        (type_transaction = 'DEPOT'   AND montant >= 5000 AND montant <= 50000000)
        OR
        (type_transaction = 'RETRAIT' AND montant >= 5000 AND montant <= 5000000)
    ),

    INDEX idx_transaction_compte_date (id_compte, date_transaction)
) ENGINE=InnoDB;

-- ==========================================================
-- 5. TABLE : user (connexion au système)
-- ==========================================================
CREATE TABLE `user` (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
