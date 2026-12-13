<?php

declare(strict_types=1);

require_once __DIR__ . '/../../core/application/bootstrap.php';
require_once __DIR__ . '/../repository/PdoClientRepository.php';
require_once __DIR__ . '/../repository/PdoCompteRepository.php';
require_once __DIR__ . '/../repository/PdoCarteBancaireRepository.php';
require_once __DIR__ . '/../repository/PdoTransactionRepository.php';

class LecturesBancaires implements ConsultationPort
{
    private PDO $pdo;
    private PdoClientRepository $clientRepository;
    private PdoCompteRepository $compteRepository;
    private PdoCarteBancaireRepository $carteRepository;
    private PdoTransactionRepository $transactionRepository;

    public function __construct(
        PDO $pdo,
        PdoClientRepository $clientRepository,
        PdoCompteRepository $compteRepository,
        PdoCarteBancaireRepository $carteRepository,
        PdoTransactionRepository $transactionRepository
    ) {
        $this->pdo                   = $pdo;
        $this->clientRepository      = $clientRepository;
        $this->compteRepository      = $compteRepository;
        $this->carteRepository       = $carteRepository;
        $this->transactionRepository = $transactionRepository;
    }

    // ==========================================================
    // 5 méthodes imposées par le port ConsultationPort
    // ==========================================================

    public function clientParEmail(EmailClient $email): ?Client
    {
        return $this->clientRepository->trouverParEmail($email->getEmail());
    }

    public function compteParNumero(NumeroCompte $numero): ?Compte
    {
        return $this->compteRepository->trouverParNumero($numero->getNumero());
    }

    public function carteParNumero(NumeroCarte $numero): ?CarteBancaire
    {
        return $this->carteRepository->trouverParNumero($numero->getNumero());
    }

    public function carteDuCompte(int $idCompte): ?CarteBancaire
    {
        return $this->carteRepository->trouverParCompte($idCompte);
    }

    /** @return Transaction[] */
    public function transactionsDuCompte(int $idCompte): array
    {
        return $this->transactionRepository->listerParCompte($idCompte);
    }

    // ==========================================================
    // Lectures rapides (tableaux) pour l'affichage / présentation
    // ==========================================================

    public function listerClients(?string $recherche = null): array
    {
        $sql = 'SELECT id_client, nom, email, telephone, adresse, date_naissance, nb_compte, statut, created_at
                FROM client';
        $params = [];

        if ($recherche !== null && trim($recherche) !== '') {
            $sql .= ' WHERE nom LIKE :q OR email LIKE :q OR telephone LIKE :q';
            $params['q'] = '%' . trim($recherche) . '%';
        }

        $sql .= ' ORDER BY nom ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function listerComptes(?int $idClient = null, ?string $etat = null): array
    {
        $sql = 'SELECT
                    c.id_compte,
                    c.numero_compte,
                    c.solde,
                    c.type_compte,
                    c.etat,
                    c.created_at,
                    cl.id_client,
                    cl.nom AS nom_client,
                    cb.id_carte,
                    cb.numero_carte,
                    cb.etat AS etat_carte
                FROM compte c
                INNER JOIN client cl ON cl.id_client = c.id_client
                LEFT JOIN carte_bancaire cb ON cb.id_compte = c.id_compte
                WHERE 1=1';

        $params = [];

        if ($idClient !== null) {
            $sql .= ' AND c.id_client = :id_client';
            $params['id_client'] = $idClient;
        }

        if ($etat !== null && trim($etat) !== '') {
            $sql .= ' AND c.etat = :etat';
            $params['etat'] = $etat;
        }

        $sql .= ' ORDER BY c.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function listerCartes(?string $etat = null): array
    {
        $sql = 'SELECT
                    cb.id_carte,
                    cb.numero_carte,
                    cb.date_expiration,
                    cb.etat,
                    c.id_compte,
                    c.numero_compte,
                    cl.nom AS nom_client
                FROM carte_bancaire cb
                INNER JOIN compte c ON c.id_compte = cb.id_compte
                INNER JOIN client cl ON cl.id_client = c.id_client';

        $params = [];

        if ($etat !== null && trim($etat) !== '') {
            $sql .= ' WHERE cb.etat = :etat';
            $params['etat'] = $etat;
        }

        $sql .= ' ORDER BY cb.date_expiration ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function historiqueTransactions(?int $idCompte = null, ?string $type = null, int $limite = 50): array
    {
        $sql = 'SELECT
                    t.id_transaction,
                    t.type_transaction,
                    t.montant,
                    t.motif,
                    t.date_transaction,
                    c.id_compte,
                    c.numero_compte,
                    cl.nom AS nom_client,
                    cb.numero_carte
                FROM `transaction` t
                INNER JOIN compte c ON c.id_compte = t.id_compte
                INNER JOIN client cl ON cl.id_client = c.id_client
                LEFT JOIN carte_bancaire cb ON cb.id_carte = t.id_carte
                WHERE 1=1';

        $params = [];

        if ($idCompte !== null) {
            $sql .= ' AND t.id_compte = :id_compte';
            $params['id_compte'] = $idCompte;
        }

        if ($type !== null && trim($type) !== '') {
            $sql .= ' AND t.type_transaction = :type';
            $params['type'] = $type;
        }

        $sql .= ' ORDER BY t.date_transaction DESC LIMIT ' . max(1, $limite);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function statistiquesGlobales(): array
    {
        $nbClients = (int) $this->pdo
            ->query("SELECT COUNT(*) FROM client")
            ->fetchColumn();

        $nbComptesActifs = (int) $this->pdo
            ->query("SELECT COUNT(*) FROM compte WHERE etat = 'ACTIF'")
            ->fetchColumn();

        $totalDepotsEnBanque = (int) $this->pdo
            ->query("SELECT COALESCE(SUM(solde), 0) FROM compte WHERE etat != 'CLOTURER'")
            ->fetchColumn();

        $nbTransactions = (int) $this->pdo
            ->query("SELECT COUNT(*) FROM `transaction`")
            ->fetchColumn();

        return [
            'nb_clients'            => $nbClients,
            'nb_comptes_actifs'     => $nbComptesActifs,
            'total_soldes'          => $totalDepotsEnBanque,
            'nb_transactions_total' => $nbTransactions,
        ];
    }
}