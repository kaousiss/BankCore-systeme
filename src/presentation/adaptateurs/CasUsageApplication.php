<?php
/**
 * Adaptateur entre la présentation et la VRAIE couche Application (BanqueUseCase de Mousto).
 *
 * BanqueServiceReel attend un objet « cas d'usage » qui parle le vocabulaire de la présentation
 * (numéros de compte, tableaux simples). BanqueUseCase parle un autre vocabulaire (ids, objets du domaine,
 * inscrireClient, effectuerDepot...). Cette classe fait la traduction, sans AUCUNE règle métier :
 * les règles restent dans le domaine et dans BanqueUseCase.
 *
 * Ce qui manque encore dans BanqueUseCase : cette classe l'appelle dès que ces méthodes existent ; en attendant,
 * elle confie ces trois opérations au complément provisoire (BanqueUseCaseProposition) :
 *   changerStatutClient(int $idClient, string $statut)   // ACTIF | SUSPENDU
 *   changerEtatCompte(int $idCompte, string $etat)       // ACTIF | GELER | CLOTURER
 *   activerCarte(int $idCarte)
 * Optionnel : un 3e paramètre ?string $motif sur effectuerDepot() et effectuerRetrait().
 */
require_once __DIR__ . '/../contrats/BanqueServiceInterface.php';
require_once __DIR__ . '/EmetteurCarte.php';

final class CasUsageApplication
{
    /** @param BanqueUseCase $uc  @param object $app expose ->lectures (LecturesBancaires), pour retrouver les ids */
    public function __construct(private object $uc, private object $app, private ?object $complement = null) {}

    /** Vrai si BanqueUseCase sait enregistrer le motif saisi (3e paramètre) ; sinon le champ « motif » est masqué. */
    public function accepteMotif(): bool
    {
        return (new ReflectionMethod($this->uc, 'effectuerDepot'))->getNumberOfParameters() >= 3;
    }

    // ───────────── Clients ─────────────

    public function creerClient(array $d): int
    {
        $client = $this->uc->inscrireClient($d['nom'], $d['email'], $d['dateNaissance'], $d['telephone'], $d['adresse']);
        $id = $client->getId();
        if ($id === null) {   // le port de lecture n'a pas relu le client : on retrouve son id par l'email
            foreach ($this->app->lectures->listerClients($d['email']) as $ligne) {
                if (strcasecmp($ligne['email'], $d['email']) === 0) {
                    $id = (int)$ligne['id_client'];
                }
            }
        }
        return $id ?? throw new BanqueException('Client enregistré, mais son numéro est introuvable.');
    }

    public function changerStatutClient(int $clientId, string $statut): void
    {
        if (method_exists($this->uc, 'changerStatutClient')) {
            $this->uc->changerStatutClient($clientId, $statut);
            return;
        }
        $this->complementOu('Suspendre ou réactiver un client')->changerStatutClient($clientId, $statut);
    }

    // ───────────── Comptes ─────────────

    public function creerCompte(int $clientId, string $type): string
    {
        $compte = $this->uc->ouvrirCompte($clientId, $type);
        return $compte->getNumCompte()->getNumero();
    }

    public function changerEtatCompte(string $numeroCompte, string $etat): void
    {
        if (method_exists($this->uc, 'changerEtatCompte')) {
            $this->uc->changerEtatCompte($this->idCompte($numeroCompte), $etat);
            return;
        }
        $this->complementOu('Geler, réactiver ou clôturer un compte')->changerEtatCompte($numeroCompte, $etat);
    }

    // ───────────── Opérations ─────────────

    public function deposer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->mouvement('effectuerDepot', $numeroCompte, $montant, $motif);
    }

    public function retirer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->mouvement('effectuerRetrait', $numeroCompte, $montant, $motif);
    }

    private function mouvement(string $methode, string $numeroCompte, int $montant, string $motif): void
    {
        $id = $this->idCompte($numeroCompte);
        // Le motif n'est transmis que si BanqueUseCase sait le recevoir (3e paramètre).
        if ($this->accepteMotif()) {
            $this->uc->$methode($id, $montant, trim($motif) !== '' ? trim($motif) : null);
        } else {
            $this->uc->$methode($id, $montant);
        }
    }

    // ───────────── Cartes ─────────────

    /** Numéro et CVV sont fabriqués par l'émetteur (EmetteurCarte) ; l'expiration est fixée par le domaine. */
    public function associerCarte(string $numeroCompte): void
    {
        $idCompte = $this->idCompte($numeroCompte);
        // La base n'accepte qu'une carte par compte, même bloquée : on refuse avant d'émettre.
        if ($this->app->carteRepository->trouverParCompte($idCompte) !== null) {
            throw new BanqueException('Ce compte a déjà une carte bancaire.');
        }
        for ($essai = 1; ; $essai++) {
            try {
                $this->uc->emettreCarte($idCompte, EmetteurCarte::numero(), EmetteurCarte::cvv());
                return;
            } catch (PDOException $e) {
                if ($essai >= 3 || stripos($e->getMessage(), 'numero_carte') === false) {
                    throw $e;   // doublon de numéro (rarissime) : on retente ; toute autre erreur remonte
                }
            }
        }
    }

    public function changerEtatCarte(string $numeroCompte, string $etat): void
    {
        $idCarte = $this->idCarte($numeroCompte);
        if (strtoupper($etat) === 'INACTIF') {
            $this->uc->bloquerCarte($idCarte);
            return;
        }
        if (method_exists($this->uc, 'activerCarte')) {
            $this->uc->activerCarte($idCarte);
            return;
        }
        $this->complementOu('Réactiver une carte')->changerEtatCarte($numeroCompte, $etat);
    }

    // ───────────── outils ─────────────

    private function complementOu(string $libelle): object
    {
        return $this->complement
            ?? throw new BanqueException("$libelle n'est pas encore disponible dans la couche application.");
    }

    private function idCompte(string $numeroCompte): int
    {
        $compte = $this->app->compteRepository->trouverParNumero($numeroCompte);
        if ($compte === null || $compte->getIdCompte() === null) {
            throw new BanqueException('Compte introuvable.');
        }
        return (int)$compte->getIdCompte();
    }

    private function idCarte(string $numeroCompte): int
    {
        $carte = $this->app->carteRepository->trouverParCompte($this->idCompte($numeroCompte));
        if ($carte === null || $carte->getIdCarte() === null) {
            throw new BanqueException('Ce compte n\'a pas de carte.');
        }
        return (int)$carte->getIdCarte();
    }
}
