<?php

declare(strict_types=1);

class CarteBancaireORM
{
    public ?int $id_carte;
    public int $id_compte;
    public string $numero_carte;
    public string $date_expiration;
    public string $ccv;
    public string $etat;

    public function __construct(
        ?int $id_carte,
        int $id_compte,
        string $numero_carte,
        string $date_expiration,
        string $ccv,
        string $etat = 'ACTIVE'
    ) {
        $this->id_carte        = $id_carte;
        $this->id_compte       = $id_compte;
        $this->numero_carte    = $numero_carte;
        $this->date_expiration = $date_expiration;
        $this->ccv             = $ccv;
        $this->etat            = $etat;
    }

    public static function trouverParId(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM carte_bancaire WHERE id_carte = :id');
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne ? self::depuisLigne($ligne) : null;
    }

    public static function trouverParCompte(PDO $pdo, int $idCompte): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM carte_bancaire WHERE id_compte = :id_compte');
        $stmt->execute(['id_compte' => $idCompte]);
        $ligne = $stmt->fetch();

        return $ligne ? self::depuisLigne($ligne) : null;
    }

    public static function creer(PDO $pdo, self $carte): int
    {
        $sql = 'INSERT INTO carte_bancaire (id_compte, numero_carte, date_expiration, ccv, etat)
                VALUES (:id_compte, :numero_carte, :date_expiration, :ccv, :etat)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id_compte'       => $carte->id_compte,
            'numero_carte'    => $carte->numero_carte,
            'date_expiration' => $carte->date_expiration,
            'ccv'             => $carte->ccv,
            'etat'            => $carte->etat,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function mettreAJour(PDO $pdo, self $carte): void
    {
        $sql = 'UPDATE carte_bancaire
                SET etat = :etat
                WHERE id_carte = :id_carte';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'etat'     => $carte->etat,
            'id_carte' => $carte->id_carte,
        ]);
    }

    private static function depuisLigne(array $ligne): self
    {
        return new self(
            (int) $ligne['id_carte'],
            (int) $ligne['id_compte'],
            $ligne['numero_carte'],
            $ligne['date_expiration'],
            $ligne['ccv'],
            $ligne['etat']
        );
    }
}