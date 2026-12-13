<?php

declare(strict_types=1);

class TransactionORM
{
    public ?int $id_transaction;
    public int $id_compte;
    public ?int $id_carte;
    public string $type_transaction;
    public int $montant;
    public ?string $motif;
    public ?string $date_transaction;

    public function __construct(
        ?int $id_transaction,
        int $id_compte,
        ?int $id_carte,
        string $type_transaction,
        int $montant,
        ?string $motif = null,
        ?string $date_transaction = null
    ) {
        $this->id_transaction   = $id_transaction;
        $this->id_compte        = $id_compte;
        $this->id_carte         = $id_carte;
        $this->type_transaction = $type_transaction;
        $this->montant          = $montant;
        $this->motif            = $motif;
        $this->date_transaction = $date_transaction;
    }

    public static function trouverParId(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM `transaction` WHERE id_transaction = :id');
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            return null;
        }

        return new self(
            (int) $ligne['id_transaction'],
            (int) $ligne['id_compte'],
            $ligne['id_carte'] !== null ? (int) $ligne['id_carte'] : null,
            $ligne['type_transaction'],
            (int) $ligne['montant'],
            $ligne['motif'],
            $ligne['date_transaction']
        );
    }

    public static function creer(PDO $pdo, self $transaction): int
    {
        $sql = 'INSERT INTO `transaction` (id_compte, id_carte, type_transaction, montant, motif)
                VALUES (:id_compte, :id_carte, :type_transaction, :montant, :motif)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id_compte'        => $transaction->id_compte,
            'id_carte'         => $transaction->id_carte,
            'type_transaction' => $transaction->type_transaction,
            'montant'          => $transaction->montant,
            'motif'            => $transaction->motif,
        ]);

        return (int) $pdo->lastInsertId();
    }
}