<?php

declare(strict_types=1);

require_once __DIR__ . '/../../core/application/bootstrap.php';
require_once __DIR__ . '/../bdd/orm/CompteORM.php';
require_once __DIR__ . '/PdoClientRepository.php';

class PdoCompteRepository implements CompteRepository
{
    private PDO $pdo;
    private PdoClientRepository $clientRepository;

    public function __construct(PDO $pdo, PdoClientRepository $clientRepository)
    {
        $this->pdo              = $pdo;
        $this->clientRepository = $clientRepository;
    }

    // === Méthodes imposées par le port CompteRepository ===

    public function compte(int $idCompte): Compte
    {
        $compte = $this->trouverParId($idCompte);
        if ($compte === null) {
            throw new RuntimeException("Compte #{$idCompte} introuvable.");
        }

        return $compte;
    }

    public function creerCompte(Compte $compte): void
    {
        $this->sauvegarder($compte);
    }

    // === Méthodes internes / Consultation ===

    public function trouverParId(int $id): ?Compte
    {
        $orm = CompteORM::trouverParId($this->pdo, $id);

        return $orm !== null ? $this->versEntite($orm) : null;
    }

    public function trouverParNumero(string $numeroCompte): ?Compte
    {
        $orm = CompteORM::trouverParNumero($this->pdo, $numeroCompte);

        return $orm !== null ? $this->versEntite($orm) : null;
    }

    public function compterComptesNonClotures(int $idClient): int
    {
        return CompteORM::compterComptesNonClotures($this->pdo, $idClient);
    }

    public function sauvegarder(Compte $compte): int
    {
        $orm = $this->versORM($compte);

        if ($compte->getIdCompte() === null) {
            return CompteORM::creer($this->pdo, $orm);
        }

        CompteORM::mettreAJour($this->pdo, $orm);
        return $compte->getIdCompte();
    }

    private function versEntite(CompteORM $orm): Compte
    {
        $client = $this->clientRepository->trouverParId($orm->id_client);
        if ($client === null) {
            throw new RuntimeException("Client introuvable pour le compte #{$orm->id_compte}.");
        }

        $compte = new Compte(
            new TypeCompte($orm->type_compte),
            $client,
            new NumeroCompte($orm->numero_compte),
            new EtatCompte($orm->etat),
            $orm->id_compte
        );

        if ($orm->solde > 0) {
            $compte->getSolde()->ajouter($orm->solde);
        }

        return $compte;
    }

    private function versORM(Compte $compte): CompteORM
    {
        $idClient = $compte->getClient()->getId();
        if ($idClient === null) {
            throw new RuntimeException("Le client doit être enregistré avant de sauvegarder son compte.");
        }

        return new CompteORM(
            $compte->getIdCompte(),
            $idClient,
            $compte->getNumCompte()->getNumero(),
            $compte->getSolde()->getSolde(),
            $compte->getType()->getType(),
            $compte->getEtat() ? $compte->getEtat()->getEtat() : 'ACTIF'
        );
    }
}