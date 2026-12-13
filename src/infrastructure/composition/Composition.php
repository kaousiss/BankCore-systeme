<?php

declare(strict_types=1);

require_once __DIR__ . '/../../core/application/bootstrap.php';
require_once __DIR__ . '/../bdd/ConnexionPDO.php';
require_once __DIR__ . '/../repository/PdoUnitOfWork.php';
require_once __DIR__ . '/../repository/PdoClientRepository.php';
require_once __DIR__ . '/../repository/PdoCompteRepository.php';
require_once __DIR__ . '/../repository/PdoCarteBancaireRepository.php';
require_once __DIR__ . '/../repository/PdoTransactionRepository.php';
require_once __DIR__ . '/../lectures/LecturesBancaires.php';

class Composition
{
    public readonly PDO $pdo;
    public readonly PdoUnitOfWork $unitOfWork;
    public readonly PdoClientRepository $clientRepository;
    public readonly PdoCompteRepository $compteRepository;
    public readonly PdoCarteBancaireRepository $carteRepository;
    public readonly PdoTransactionRepository $transactionRepository;
    public readonly LecturesBancaires $lectures;
    public readonly BanqueUseCase $banqueUseCase;

    private function __construct()
    {
        $this->pdo                   = ConnexionPDO::obtenirConnexion();
        $this->unitOfWork            = new PdoUnitOfWork($this->pdo);
        $this->clientRepository      = new PdoClientRepository($this->pdo);
        $this->compteRepository      = new PdoCompteRepository($this->pdo, $this->clientRepository);
        $this->carteRepository       = new PdoCarteBancaireRepository($this->pdo, $this->compteRepository);
        $this->transactionRepository = new PdoTransactionRepository(
            $this->pdo,
            $this->compteRepository,
            $this->carteRepository
        );
        $this->lectures = new LecturesBancaires(
            $this->pdo,
            $this->clientRepository,
            $this->compteRepository,
            $this->carteRepository,
            $this->transactionRepository
        );

        // Assemblage final de la couche Application avec ton Infrastructure
        $this->banqueUseCase = new BanqueUseCase(
            $this->clientRepository,
            $this->compteRepository,
            $this->carteRepository,
            $this->transactionRepository,
            $this->lectures
        );
    }

    public static function construire(): self
    {
        return new self();
    }
}