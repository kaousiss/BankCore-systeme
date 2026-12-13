<?php

declare(strict_types=1);

require_once __DIR__ . '/../../core/application/bootstrap.php';
require_once __DIR__ . '/../bdd/orm/ClientORM.php';

class PdoClientRepository implements ClientRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // === Méthodes imposées par le port ClientRepository ===

    public function client(int $id): Client
    {
        $client = $this->trouverParId($id);
        if ($client === null) {
            throw new RuntimeException("Client #{$id} introuvable.");
        }

        return $client;
    }

    public function enreigistrerClient(Client $client)
    {
        return $this->sauvegarder($client);
    }

    // === Méthodes internes / Consultation ===

    public function trouverParId(int $id): ?Client
    {
        $orm = ClientORM::trouverParId($this->pdo, $id);

        return $orm !== null ? $this->versEntite($orm) : null;
    }

    public function trouverParEmail(string $email): ?Client
    {
        $stmt = $this->pdo->prepare('SELECT * FROM client WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            return null;
        }

        $orm = new ClientORM(
            (int) $ligne['id_client'],
            $ligne['nom'],
            $ligne['email'],
            $ligne['telephone'],
            $ligne['adresse'],
            $ligne['date_naissance'],
            (int) $ligne['nb_compte'],
            $ligne['statut']
        );

        return $this->versEntite($orm);
    }

    public function sauvegarder(Client $client): int
    {
        $orm = $this->versORM($client);

        if ($client->getId() === null) {
            return ClientORM::creer($this->pdo, $orm);
        }

        ClientORM::mettreAJour($this->pdo, $orm);
        return $client->getId();
    }

    private function versEntite(ClientORM $orm): Client
    {
        $client = new Client(
            $orm->nom,
            new EmailClient($orm->email),
            new DateNaissanceClient(new DateTime($orm->date_naissance)),
            new TelClient($orm->telephone),
            $orm->adresse,
            new StatutClient($orm->statut),
            $orm->id_client
        );

        $client->setNbCompte(new NombreCompte($orm->nb_compte));

        return $client;
    }

    private function versORM(Client $client): ClientORM
    {
        return new ClientORM(
            $client->getId(),
            $client->getNom(),
            $client->getEmail()->getEmail(),
            $client->getTelephone()->getTelephone(),
            $client->getAdresse(),
            $client->getDateNaissance()->getDateNaissance()->format('Y-m-d'),
            $client->getNbCompte()->getNbCompte(),
            $client->getStatut() ? $client->getStatut()->getStatut() : 'ACTIF'
        );
    }
}