<?php

declare(strict_types=1);

class ClientORM
{
    public ?int $id_client;
    public string $nom;
    public string $email;
    public string $telephone;
    public string $adresse;
    public string $date_naissance;
    public int $nb_compte;
    public string $statut;

    public function __construct(
        ?int $id_client,
        string $nom,
        string $email,
        string $telephone,
        string $adresse,
        string $date_naissance,
        int $nb_compte = 0,
        string $statut = 'ACTIF'
    ) {
        $this->id_client      = $id_client;
        $this->nom            = $nom;
        $this->email          = $email;
        $this->telephone      = $telephone;
        $this->adresse        = $adresse;
        $this->date_naissance = $date_naissance;
        $this->nb_compte      = $nb_compte;
        $this->statut         = $statut;
    }

    /** Équivalent de MembreORM.objects.get(pk=id) */
    public static function trouverParId(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM client WHERE id_client = :id');
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            return null;
        }

        return new self(
            (int) $ligne['id_client'],
            $ligne['nom'],
            $ligne['email'],
            $ligne['telephone'],
            $ligne['adresse'],
            $ligne['date_naissance'],
            (int) $ligne['nb_compte'],
            $ligne['statut']
        );
    }

    /** Équivalent de MembreORM.objects.create(...) */
    public static function creer(PDO $pdo, self $client): int
    {
        // <-- MODIFIÉ : ", motif" supprimé de la liste des colonnes
        $sql = 'INSERT INTO client (nom, email, telephone, adresse, date_naissance, nb_compte, statut)
                VALUES (:nom, :email, :telephone, :adresse, :date_naissance, :nb_compte, :statut)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'nom'            => $client->nom,
            'email'          => $client->email,
            'telephone'      => $client->telephone,
            'adresse'        => $client->adresse,
            'date_naissance' => $client->date_naissance,
            'nb_compte'      => $client->nb_compte,
            'statut'         => $client->statut,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /** Équivalent de MembreORM.objects.filter(pk=id).update(...) */
    public static function mettreAJour(PDO $pdo, self $client): void
    {
        $sql = 'UPDATE client
                SET nom = :nom,
                    email = :email,
                    telephone = :telephone,
                    adresse = :adresse,
                    date_naissance = :date_naissance,
                    nb_compte = :nb_compte,
                    statut = :statut
                WHERE id_client = :id_client';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'nom'            => $client->nom,
            'email'          => $client->email,
            'telephone'      => $client->telephone,
            'adresse'        => $client->adresse,
            'date_naissance' => $client->date_naissance,
            'nb_compte'      => $client->nb_compte,
            'statut'         => $client->statut,
            'id_client'      => $client->id_client,
        ]);
    }
}