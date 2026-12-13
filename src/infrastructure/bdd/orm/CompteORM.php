<?php

declare(strict_types=1);

class CompteORM
{
    public ?int $id_compte;
    public int $id_client;
    public string $numero_compte;
    public int $solde;
    public string $type_compte;
    public string $etat;

    public function __construct(
        ?int $id_compte,
        int $id_client,
        string $numero_compte,
        int $solde = 0,
        string $type_compte = 'COURANT',
        string $etat = 'ACTIF'
    ) {
        $this->id_compte     = $id_compte;
        $this->id_client     = $id_client;
        $this->numero_compte = $numero_compte;
        $this->solde         = $solde;
        $this->type_compte   = $type_compte;
        $this->etat          = $etat;
    }

    public static function trouverParId(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM compte WHERE id_compte = :id');
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne ? self::depuisLigne($ligne) : null;
    }

    public static function trouverParNumero(PDO $pdo, string $numeroCompte): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM compte WHERE numero_compte = :numero');
        $stmt->execute(['numero' => $numeroCompte]);
        $ligne = $stmt->fetch();

        return $ligne ? self::depuisLigne($ligne) : null;
    }

    public static function compterComptesNonClotures(PDO $pdo, int $idClient): int
    {
        $sql = "SELECT COUNT(*) FROM compte WHERE id_client = :id_client AND etat != 'CLOTURER'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id_client' => $idClient]);

        return (int) $stmt->fetchColumn();
    }

    public static function creer(PDO $pdo, self $compte): int
    {
        $sql = 'INSERT INTO compte (id_client, numero_compte, solde, type_compte, etat)
                VALUES (:id_client, :numero_compte, :solde, :type_compte, :etat)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id_client'     => $compte->id_client,
            'numero_compte' => $compte->numero_compte,
            'solde'         => $compte->solde,
            'type_compte'   => $compte->type_compte,
            'etat'          => $compte->etat,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function mettreAJour(PDO $pdo, self $compte): void
    {
        $sql = 'UPDATE compte
                SET solde = :solde,
                    type_compte = :type_compte,
                    etat = :etat
                WHERE id_compte = :id_compte';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'solde'       => $compte->solde,
            'type_compte' => $compte->type_compte,
            'etat'        => $compte->etat,
            'id_compte'   => $compte->id_compte,
        ]);
    }

    private static function depuisLigne(array $ligne): self
    {
        return new self(
            (int) $ligne['id_compte'],
            (int) $ligne['id_client'],
            $ligne['numero_compte'],
            (int) $ligne['solde'],
            $ligne['type_compte'],
            $ligne['etat']
        );
    }
}