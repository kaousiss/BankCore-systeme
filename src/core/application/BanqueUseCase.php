<?php
/***
 * ===============================================================
 * COUCHE APPLICATION — les cas d'utilisation de la banque
 * ===============================================================
 *
 * A RETENIR POUR LA PRESENTATION :
 *
 * Cette classe ne sait PAS faire les calculs bancaires.
 * Elle fait toujours les MEMES 4 étapes :
 *
 *   1. Je reçois les informations (nom, montant, ...).
 *   2. Je charge les objets du DOMAINE grâce aux ports (les repositories).
 *   3. Je demande à l'objet du domaine de travailler :
 *        exemple : $compte->retirer($montant).
 *   4. Je sauvegarde le résultat avec les ports.
 *
 * Les RÈGLES métier ne sont pas ici :
 *   - "le solde ne peut pas être négatif"  -> Compte::retirer()
 *   - "le client doit être majeur"         -> DateNaissanceClient::estMajeur()
 *   - "5 comptes maximum"                  -> EligibiteService
 *
 * Analogie : le domaine = le CUISINIER (il sait cuisiner),
 *            l'application = le SERVEUR (il prend la commande et la transmet),
 *            les ports = le TÉLÉPHONE vers le frigo (la base de données).
 */
class BanqueUseCase
{
    private ClientRepository $clients;
    private CompteRepository $comptes;
    private CarteBancaireRepository $cartes;
    private TransactionRepository $transactions;
    private ConsultationPort $consultation;

    public function __construct(
        ClientRepository $clients,
        CompteRepository $comptes,
        CarteBancaireRepository $cartes,
        TransactionRepository $transactions,
        ConsultationPort $consultation
    ) {
        $this->clients = $clients;
        $this->comptes = $comptes;
        $this->cartes = $cartes;
        $this->transactions = $transactions;
        $this->consultation = $consultation;
    }

    /* ==========================================================
       UC-01 : Inscrire un client
       ========================================================== */
    public function inscrireClient(
        string $nom,
        string $email,
        string $dateNaissance,
        string $telephone,
        string $adresse
    ): Client {
        // Étape 1 : contrôler les informations reçues.
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Adresse email invalide.');
        }
        if ($this->consultation->clientParEmail(new EmailClient($email)) !== null) {
            throw new Exception('Cet email est déjà utilisé par un client.');
        }

        $date = DateTime::createFromFormat('!Y-m-d', trim($dateNaissance));
        if ($date === false) {
            throw new Exception('Date de naissance invalide (format YYYY-MM-DD).');
        }
        $dateVO = new DateNaissanceClient($date);
        if (!$dateVO->estMajeur()) {
            throw new Exception('Le client doit être majeur.');
        }

        $telephoneVO = new TelClient(trim($telephone));
        if (!$telephoneVO->verifierTelephone()) {
            throw new Exception('Numéro de téléphone invalide.');
        }

        // Étape 2 + 3 : créer l'objet du domaine.
        // Le domaine décide tout seul : statut ACTIF et 0 compte au départ.
        $client = new Client(
            trim($nom),
            new EmailClient($email),
            $dateVO,
            $telephoneVO,
            trim($adresse)
        );

        // Étape 4 : demander au port de sauvegarder.
        $this->clients->enreigistrerClient($client);

        // La base donne un numéro au client : on le relit grâce à son email.
        return $this->consultation->clientParEmail($client->getEmail()) ?? $client;
    }

    /* ==========================================================
       UC-02 : Ouvrir un compte
       ========================================================== */
    public function ouvrirCompte(int $idClient, string $typeCompte): Compte
    {
        // Étape 2 : chercher le client avec le port.
        $client = $this->clients->client($idClient);

        $type = new TypeCompte($typeCompte);
        if (!$type->estValide()) {
            throw new Exception('Type de compte invalide (COURANT, EPARGNE, INVESTISSEMENT).');
        }

        // Étape 3 : le SERVICE DU DOMAINE vérifie les règles
        // (client actif et pas plus de 5 comptes).
        $eligibilite = new EligibiteService();
        $eligibilite->peutAvoirCompte($client);

        // Le compte se donne lui-même son numéro et son solde à 0.
        $compte = new Compte($type, $client);

        // Étape 4 : sauvegarder le compte...
        $this->comptes->creerCompte($compte);

        // ... et mettre à jour le nombre de comptes du client.
        $client->setNbCompte(new NombreCompte($client->getNbCompte()->getNbCompte() + 1));
        $this->clients->enreigistrerClient($client);

        // On relit le compte pour récupérer l'id donné par la base.
        $numero = $compte->getNumCompte();
        if ($numero === null) {
            throw new Exception('Le compte n\'a pas de numéro.');
        }

        return $this->consultation->compteParNumero($numero) ?? $compte;
    }

    /* ==========================================================
       UC-03 : Émettre une carte bancaire
       ========================================================== */
    public function emettreCarte(
        int $idCompte,
        string $numeroCarte,
        string $cvv,
        ?string $dateExpiration = null
    ): CarteBancaire {
        $compte = $this->comptes->compte($idCompte);
        if (!$compte->estActif()) {
            throw new Exception('Impossible d émettre une carte sur un compte inactif.');
        }

        $numero = new NumeroCarte(trim($numeroCarte));
        if (!$numero->estValide()) {
            throw new Exception('Numéro de carte invalide (XXXX-XXXX-XXXX-XXXX).');
        }

        $cvvVO = new Cvv(trim($cvv));
        if (!$cvvVO->estValide()) {
            throw new Exception('CVV invalide (3 chiffres).');
        }

        $dateVO = null;
        if ($dateExpiration !== null) {
            $date = DateTime::createFromFormat('!Y-m-d', trim($dateExpiration));
            if ($date === false) {
                throw new Exception('Date d expiration invalide.');
            }
            $dateVO = new DateExpiration($date);
            if (!$dateVO->estValide()) {
                throw new Exception('La carte est expirée.');
            }
        }

        // Règle : un compte n'a qu'une seule carte active.
        $carteExistante = $this->consultation->carteDuCompte($idCompte);
        if ($carteExistante !== null && $carteExistante->estActif()) {
            throw new Exception('Ce compte possède déjà une carte active.');
        }

        // Le domaine donne une expiration par défaut (aujourd'hui + 2 ans)
        // si aucune date n'est transmise.
        $carte = new CarteBancaire($numero, $cvvVO, $compte, $dateVO);
        $this->cartes->creerCarte($carte);

        return $this->consultation->carteParNumero($numero) ?? $carte;
    }

    /* ==========================================================
       UC-04 : Faire un dépôt
       ========================================================== */
    public function effectuerDepot(int $idCompte, int $montant): Transaction
    {
        $compte = $this->comptes->compte($idCompte);

        $montantVO = new MontantTransaction($montant);
        if (!$montantVO->verifieMontant()) {
            throw new Exception('Montant invalide (5 000 à 5 000 000 FCFA).');
        }

        // LA REGLE EST DANS LE DOMAINE : c'est le compte qui augmente son solde.
        $compte->deposer($montant);

        // On garde une trace de l'opération.
        $transaction = new Transaction(
            new TypeTransaction(TypeTransaction::DEPOT),
            'Dépôt de ' . $montant . ' FCFA',
            $compte,
            $montantVO
        );

        $this->transactions->enregistrerTransaction($transaction);
        $this->comptes->creerCompte($compte); // sauvegarde du nouveau solde

        return $transaction;
    }

    /* ==========================================================
       UC-05 : Faire un retrait
       ========================================================== */
    public function effectuerRetrait(int $idCompte, int $montant): Transaction
    {
        $compte = $this->comptes->compte($idCompte);

        $montantVO = new MontantTransaction($montant);
        if (!$montantVO->verifieMontant()) {
            throw new Exception('Montant invalide (5 000 à 5 000 000 FCFA).');
        }

        // LA REGLE EST DANS LE DOMAINE :
        // Compte::retirer() refuse si le solde n'est pas suffisant.
        $compte->retirer($montant);

        $transaction = new Transaction(
            new TypeTransaction(TypeTransaction::RETRAIT),
            'Retrait de ' . $montant . ' FCFA',
            $compte,
            $montantVO
        );

        $this->transactions->enregistrerTransaction($transaction);
        $this->comptes->creerCompte($compte);

        return $transaction;
    }

    /* ==========================================================
       Bloquer une carte bancaire
       ========================================================== */
    public function bloquerCarte(int $idCarte): CarteBancaire
    {
        $carte = $this->cartes->carteBancaire($idCarte);

        // C'est l'objet du domaine qui change son propre état.
        $carte->desactiver();
        $this->cartes->creerCarte($carte);

        return $carte;
    }

    /* ==========================================================
       UC-06a : Consulter le solde
       ========================================================== */
    public function consulterSolde(int $idCompte): int
    {
        $compte = $this->comptes->compte($idCompte);
        return $compte->getSolde()->getSolde();
    }

    /* ==========================================================
       UC-06b : Consulter les opérations d'un compte
       ========================================================== */
    public function consulterTransactions(int $idCompte): array
    {
        // On vérifie d'abord que le compte existe.
        $this->comptes->compte($idCompte);

        // Le port de lecture renvoie la liste des transactions.
        return $this->consultation->transactionsDuCompte($idCompte);
    }
}
