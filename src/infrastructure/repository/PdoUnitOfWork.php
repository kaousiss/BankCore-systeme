<?php

declare(strict_types=1);

class PdoUnitOfWork
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function executerDansTransaction(callable $operation): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $operation();
        }

        $this->pdo->beginTransaction();

        try {
            $resultat = $operation();
            $this->pdo->commit();
            return $resultat;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}