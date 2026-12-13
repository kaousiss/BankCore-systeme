<?php
/**
 * CONTRAT entre la couche PRÉSENTATION et la couche APPLICATION.
 *
 * La présentation ne connaît QUE cette interface (jamais le domaine ni la base).
 * La personne en charge de l'Application doit faire implémenter ce contrat par
 * BanqueUseCase (ou par une classe qui l'enveloppe). Les données échangées sont
 * des tableaux simples (DTO), décrits ci-dessous.
 *
 * Toute règle métier violée doit être signalée par une BanqueException dont le
 * message est lisible par le conseiller (ex. « Le client doit avoir 18 ans »).
 */

class BanqueException extends RuntimeException
{
    /** Détail technique (SQL, fichier...) : affiché seulement en mode debug. */
    public ?string $detail = null;
}

interface BanqueServiceInterface
{
    public const TYPES_COMPTE = ['COURANT', 'EPARGNE', 'INVESTISSEMENT'];
    // Mêmes valeurs que les constantes du domaine (EtatCompte, EtatCarte, StatutClient).
    public const ETATS_COMPTE = ['ACTIF', 'GELER', 'CLOTURER'];
    public const ETATS_CARTE = ['ACTIF', 'INACTIF', 'EXPIREE'];
    // Règles du domaine, reprises ICI UNIQUEMENT pour les textes d'aide (MontantTransaction, NombreCompte).
    public const MONTANT_MIN = 5000;
    public const MONTANT_MAX = 5000000;
    public const MAX_COMPTES = 5;
    public const STATUTS_CLIENT = ['ACTIF', 'SUSPENDU'];

    /**
     * Crée un client. Le domaine refuse si moins de 18 ans.
     * @param array{nom:string,email:string,telephone:string,adresse:string,dateNaissance:string} $donnees dateNaissance = 'YYYY-MM-DD'
     * @return int identifiant du client créé
     * @throws BanqueException
     */
    public function creerClient(array $donnees): int;

    /**
     * @param ?string $recherche filtre (nom, email ou téléphone contient…), null = tous
     * @return array<int, array{id:int,nom:string,email:string,telephone:string,adresse:string,dateNaissance:string,statut:string,nbComptes:int}>
     */
    public function listerClients(?string $recherche = null): array;

    /** Suspend ou réactive un client (STATUTS_CLIENT). @throws BanqueException */
    public function changerStatutClient(int $clientId, string $statut): void;

    /** Gèle, réactive ou clôture un compte (ETATS_COMPTE). @throws BanqueException */
    public function changerEtatCompte(string $numeroCompte, string $etat): void;

    /** Bloque (INACTIF) ou active (ACTIF) la carte du compte (ETATS_CARTE). @throws BanqueException */
    public function changerEtatCarte(string $numeroCompte, string $etat): void;

    /**
     * Ouvre un compte (COURANT | EPARGNE | INVESTISSEMENT) pour un client. Le compte démarre à 0 : l'argent arrive par un dépôt.
     * @return string numéro du compte créé (ex. CMPT-1000-1)
     * @throws BanqueException
     */
    public function creerCompte(int $clientId, string $type): string;

    /**
     * @return array<int, array{numero:string,clientId:int,clientNom:string,type:string,solde:int,etat:string,
     *                          carte:?array{numeroMasque:string,expiration:string,etat:string}}>  (etat carte : ACTIF|INACTIF|EXPIREE)
     */
    public function listerComptes(?int $clientId = null): array;

    /** @return ?array même structure qu'un élément de listerComptes(), null si introuvable */
    public function consulterCompte(string $numeroCompte): ?array;

    /** @throws BanqueException */
    public function deposer(string $numeroCompte, int $montant, string $motif = ''): void;

    /** @throws BanqueException (solde insuffisant, compte gelé, etc.) */
    public function retirer(string $numeroCompte, int $montant, string $motif = ''): void;

    /**
     * Émet la carte bancaire d'un compte actif (une seule carte par compte). Comme dans une vraie banque, le numéro
     * et le CVV sont fabriqués par l'émetteur (EmetteurCarte) : le conseiller ne les saisit ni ne les voit.
     * L'expiration est fixée par le domaine. Le CVV n'est JAMAIS relu ni affiché.
     * @return array{numeroMasque:string,expiration:string,etat:string}  numeroMasque = 3 premiers chiffres + 4 derniers
     * @throws BanqueException
     */
    public function associerCarte(string $numeroCompte): array;

    /**
     * @return array<int, array{id:int,type:string,montant:int,motif:string,date:string,numeroCompte:string}>
     *         les plus récentes d'abord
     */
    public function listerTransactions(?string $numeroCompte = null, int $limite = 100): array;
}
