<?php

declare(strict_types=1);

require_once __DIR__ . '/../../core/application/bootstrap.php';
require_once __DIR__ . '/../bdd/orm/CarteBancaireORM.php';
require_once __DIR__ . '/PdoCompteRepository.php';

class PdoCarteBancaireRepository implements CarteBancaireRepository
{
    private PDO $pdo;
    private PdoCompteRepository $compteRepository;

    public function __construct(PDO $pdo, PdoCompteRepository $compteRepository)
    {
        $this->pdo              = $pdo;
        $this->compteRepository = $compteRepository;
    }

    // === Méthodes imposées par le port CarteBancaireRepository ===

    public function carteBancaire(int $idCarte): CarteBancaire
    {
        $carte = $this->trouverParId($idCarte);
        if ($carte === null) {
            throw new RuntimeException("Carte bancaire #{$idCarte} introuvable.");
        }

        return $carte;
    }

    public function creerCarte(CarteBancaire $carteBancaire)
    {
        return $this->sauvegarder($carteBancaire);
    }

    // === Méthodes internes / Consultation ===

    public function trouverParId(int $id): ?CarteBancaire
    {
        $orm = CarteBancaireORM::trouverParId($this->pdo, $id);

        return $orm !== null ? $this->versEntite($orm) : null;
    }

    public function trouverParCompte(int $idCompte): ?CarteBancaire
    {
        $orm = CarteBancaireORM::trouverParCompte($this->pdo, $idCompte);

        return $orm !== null ? $this->versEntite($orm) : null;
    }

    public function trouverParNumero(string $numeroCarte): ?CarteBancaire
    {
        $stmt = $this->pdo->prepare('SELECT * FROM carte_bancaire WHERE numero_carte = :numero');
        $stmt->execute(['numero' => $numeroCarte]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            return null;
        }

        $orm = new CarteBancaireORM(
            (int) $ligne['id_carte'],
            (int) $ligne['id_compte'],
            $ligne['numero_carte'],
            $ligne['date_expiration'],
            $ligne['ccv'],
            $ligne['etat']
        );

        return $this->versEntite($orm);
    }

    public function sauvegarder(CarteBancaire $carte): int
    {
        $orm = $this->versORM($carte);

        if ($carte->getIdCarte() === null) {
            return CarteBancaireORM::creer($this->pdo, $orm);
        }

        CarteBancaireORM::mettreAJour($this->pdo, $orm);
        return $carte->getIdCarte();
    }

    private function versEntite(CarteBancaireORM $orm): CarteBancaire
    {
        $compte = $this->compteRepository->trouverParId($orm->id_compte);
        if ($compte === null) {
            throw new RuntimeException("Compte introuvable pour la carte #{$orm->id_carte}.");
        }

        return new CarteBancaire(
            new NumeroCarte($orm->numero_carte),
            new Cvv($orm->ccv),
            $compte,
            new DateExpiration(new DateTime($orm->date_expiration)),
            new EtatCarte($orm->etat),
            $orm->id_carte
        );
    }

    private function versORM(CarteBancaire $carte): CarteBancaireORM
    {
        $idCompte = $carte->getCompte()->getIdCompte();
        if ($idCompte === null) {
            throw new RuntimeException("Le compte doit être enregistré avant d'y associer une carte.");
        }

        return new CarteBancaireORM(
            $carte->getIdCarte(),
            $idCompte,
            $carte->getNumCarte()->getNumero(),
            $carte->getDateExpiration()->getDate()->format('Y-m-d'),
            $carte->getCvv()->getCvv(),
            $carte->getEtat()->getEtat()
        );
    }
}