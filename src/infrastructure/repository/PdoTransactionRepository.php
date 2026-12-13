<?php

declare(strict_types=1);

require_once __DIR__ . '/../../core/application/bootstrap.php';
require_once __DIR__ . '/../bdd/orm/TransactionORM.php';
require_once __DIR__ . '/PdoCompteRepository.php';
require_once __DIR__ . '/PdoCarteBancaireRepository.php';

class PdoTransactionRepository implements TransactionRepository
{
    private PDO $pdo;
    private PdoCompteRepository $compteRepository;
    private PdoCarteBancaireRepository $carteRepository;

    public function __construct(
        PDO $pdo,
        PdoCompteRepository $compteRepository,
        PdoCarteBancaireRepository $carteRepository
    ) {
        $this->pdo              = $pdo;
        $this->compteRepository = $compteRepository;
        $this->carteRepository  = $carteRepository;
    }

    // === Méthodes imposées par le port TransactionRepository ===

    public function transaction(int $idTransaction): Transaction
    {
        $transaction = $this->trouverParId($idTransaction);
        if ($transaction === null) {
            throw new RuntimeException("Transaction #{$idTransaction} introuvable.");
        }

        return $transaction;
    }

    public function enregistrerTransaction(Transaction $transaction): void
    {
        $this->ajouter($transaction);
    }

    // === Méthodes internes / Consultation ===

    public function trouverParId(int $id): ?Transaction
    {
        $orm = TransactionORM::trouverParId($this->pdo, $id);

        return $orm !== null ? $this->versEntite($orm) : null;
    }

    /** @return Transaction[] */
    public function listerParCompte(int $idCompte): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM `transaction` WHERE id_compte = :id_compte ORDER BY date_transaction DESC'
        );
        $stmt->execute(['id_compte' => $idCompte]);
        $lignes = $stmt->fetchAll();

        $transactions = [];
        foreach ($lignes as $ligne) {
            $orm = new TransactionORM(
                (int) $ligne['id_transaction'],
                (int) $ligne['id_compte'],
                $ligne['id_carte'] !== null ? (int) $ligne['id_carte'] : null,
                $ligne['type_transaction'],
                (int) $ligne['montant'],
                $ligne['motif'],
                $ligne['date_transaction']
            );
            $transactions[] = $this->versEntite($orm);
        }

        return $transactions;
    }

    public function ajouter(Transaction $transaction): int
    {
        $orm = $this->versORM($transaction);

        return TransactionORM::creer($this->pdo, $orm);
    }

    private function versEntite(TransactionORM $orm): Transaction
    {
        $compte = $this->compteRepository->trouverParId($orm->id_compte);
        if ($compte === null) {
            throw new RuntimeException("Compte introuvable pour la transaction #{$orm->id_transaction}.");
        }

        $carte = null;
        if ($orm->id_carte !== null) {
            $carte = $this->carteRepository->trouverParId($orm->id_carte);
        }

        return new Transaction(
            new TypeTransaction($orm->type_transaction),
            $orm->motif ?? '',
            $compte,
            new MontantTransaction($orm->montant),
            new DateTime($orm->date_transaction ?? 'now'),
            $carte,
            $orm->id_transaction
        );
    }

    private function versORM(Transaction $transaction): TransactionORM
    {
        $idCompte = $transaction->getCompte()->getIdCompte();
        if ($idCompte === null) {
            throw new RuntimeException("Le compte doit être enregistré avant d'enregistrer une transaction.");
        }

        $idCarte = $transaction->getCarte()?->getIdCarte();

        return new TransactionORM(
            $transaction->getIdTransaction(),
            $idCompte,
            $idCarte,
            $transaction->getType()->getType(),
            $transaction->getMontant()->getMontant(),
            $transaction->getMotif(),
            $transaction->getDate()->format('Y-m-d H:i:s')
        );
    }
}