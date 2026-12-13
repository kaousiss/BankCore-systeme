<?php
/**
 * PROPOSITION de BanqueUseCase (couche Application) — à adopter par la personne en charge de l'Application.
 *
 * Pourquoi ce fichier existe : src/core/application/BanqueUseCase.php est encore vide, alors que l'interface
 * (couche présentation) a besoin des cas d'usage d'écriture. Cette classe orchestre le domaine et les dépôts
 * existants ; elle ne contient AUCUNE règle nouvelle, sauf celles marquées « RÈGLE PROPOSÉE ».
 * Quand BanqueUseCase sera prêt avec les mêmes méthodes, on supprime ce dossier (pont_provisoire/).
 *
 * Dépendances (duck typing) : $app expose clientRepository, compteRepository, carteRepository,
 * transactionRepository, unitOfWork, lectures (comme l'objet Composition de l'infrastructure).
 * Toute règle violée lève une DomaineException (message lisible par le conseiller).
 */

$domaine = __DIR__ . '/../../core/domaine/';
require_once $domaine . 'exception/DomaineException.php';
require_once $domaine . 'services/EligibiteService.php';
foreach (['EmailClient', 'TelClient', 'DateNaissanceClient', 'StatutClient', 'NombreCompte', 'TypeCompte', 'NumeroCompte',
          'SoldeCompte', 'EtatCompte', 'EtatCarte', 'NumeroCarte', 'Cvv', 'DateExpiration', 'TypeTransaction', 'MontantTransaction'] as $vo) {
    require_once $domaine . "objetvaleur/$vo.php";
}
foreach (['Client', 'Compte', 'CarteBancaire', 'Transaction'] as $entite) {
    require_once $domaine . "entites/$entite.php";
}

final class BanqueUseCaseProposition
{
    public function __construct(private object $app) {}

    // ───────────── Clients ─────────────

    /** @param array{nom:string,email:string,telephone:string,adresse:string,dateNaissance:string} $d */
    public function creerClient(array $d): int
    {
        $nom = trim($d['nom']);
        $adresse = trim($d['adresse']);
        if ($nom === '' || $adresse === '') {
            throw new DomaineException('Le nom et l\'adresse sont obligatoires.');
        }
        $email = new EmailClient($d['email']);
        if (!$email->verifierEmail()) {
            throw new DomaineException('L\'email saisi n\'est pas valide.');
        }
        $tel = new TelClient($d['telephone']);
        if (!$tel->verifierTelephone()) {
            throw new DomaineException('Le téléphone doit contenir 8 à 10 chiffres.');
        }
        $naissance = DateTime::createFromFormat('Y-m-d', $d['dateNaissance']);
        if (!$naissance) {
            throw new DomaineException('La date de naissance est invalide.');
        }
        $dateNaissance = new DateNaissanceClient($naissance);
        if (!$dateNaissance->estMajeur()) {
            throw new DomaineException('Le client doit être majeur (18 ans révolus).');
        }
        return $this->app->clientRepository->sauvegarder(new Client($nom, $email, $dateNaissance, $tel, $adresse));
    }

    public function changerStatutClient(int $clientId, string $statut): void
    {
        $client = $this->app->clientRepository->trouverParId($clientId) ?? throw new DomaineException('Client introuvable.');
        match (strtoupper($statut)) {
            StatutClient::SUSPENDU => $client->suspendre(),
            StatutClient::ACTIF => $client->activer(),
            default => throw new DomaineException('Statut de client inconnu.'),
        };
        $this->app->clientRepository->sauvegarder($client);
    }

    // ───────────── Comptes ─────────────

    /** @return string numéro du compte créé */
    public function creerCompte(int $clientId, string $type): string
    {
        $client = $this->app->clientRepository->trouverParId($clientId) ?? throw new DomaineException('Client introuvable.');
        $typeCompte = new TypeCompte($type);
        if (!$typeCompte->estValide()) {
            throw new DomaineException('Type de compte inconnu.');
        }
        $ouverts = $this->compterComptesOuverts($clientId);
        $client->setNbCompte(new NombreCompte($ouverts));
        (new EligibiteService())->peutAvoirCompte($client);   // client actif et moins de 5 comptes

        return $this->app->unitOfWork->executerDansTransaction(function () use ($client, $typeCompte, $ouverts): string {
            $id = $this->app->compteRepository->sauvegarder(new Compte($typeCompte, $client));
            $compte = $this->app->compteRepository->trouverParId($id);
            $client->setNbCompte(new NombreCompte($ouverts + 1));
            $this->app->clientRepository->sauvegarder($client);
            return $compte->getNumCompte()->getNumero();
        });
    }

    public function changerEtatCompte(string $numeroCompte, string $etat): void
    {
        $compte = $this->compte($numeroCompte);
        $etat = strtoupper($etat);
        if (!(new EtatCompte($etat))->estValide()) {
            throw new DomaineException('État de compte inconnu.');
        }
        if ($compte->getEtat()->getEtat() === EtatCompte::CLOTURER) {
            throw new DomaineException('Un compte clôturé ne peut plus être modifié.');
        }
        // RÈGLE PROPOSÉE (à valider avec le domaine) : on ne clôture pas un compte qui contient encore de l'argent.
        if ($etat === EtatCompte::CLOTURER && $compte->getSolde()->getSolde() > 0) {
            throw new DomaineException('Retirez le solde avant de clôturer le compte.');
        }
        $this->app->unitOfWork->executerDansTransaction(function () use ($compte, $etat): void {
            match ($etat) {
                EtatCompte::GELER => $compte->geler(),
                EtatCompte::ACTIF => $compte->degeler(),
                EtatCompte::CLOTURER => $compte->cloturer(),
            };
            $this->app->compteRepository->sauvegarder($compte);
            if ($etat === EtatCompte::CLOTURER) {   // un compte clôturé libère une place sur les 5 autorisées
                $client = $compte->getClient();
                $client->setNbCompte(new NombreCompte($this->compterComptesOuverts($client->getId())));
                $this->app->clientRepository->sauvegarder($client);
            }
        });
    }

    // ───────────── Opérations ─────────────

    public function deposer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->mouvement(TypeTransaction::DEPOT, $numeroCompte, $montant, $motif);
    }

    public function retirer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->mouvement(TypeTransaction::RETRAIT, $numeroCompte, $montant, $motif);
    }

    private function mouvement(string $type, string $numeroCompte, int $montant, string $motif): void
    {
        $compte = $this->compte($numeroCompte);
        $m = new MontantTransaction($montant);
        if (!$m->verifieMontant()) {
            throw new DomaineException('Le montant doit être compris entre 5 000 et 5 000 000 FCFA.');
        }
        $motif = mb_substr(trim($motif) !== '' ? trim($motif) : ($type === TypeTransaction::DEPOT ? 'Dépôt' : 'Retrait'), 0, 100);

        $this->app->unitOfWork->executerDansTransaction(function () use ($type, $compte, $montant, $m, $motif): void {
            $type === TypeTransaction::DEPOT ? $compte->deposer($montant) : $compte->retirer($montant);
            $this->app->compteRepository->sauvegarder($compte);
            $this->app->transactionRepository->ajouter(new Transaction(new TypeTransaction($type), $motif, $compte, $m));
        });
    }

    // ───────────── Cartes ─────────────

    public function associerCarte(string $numeroCompte): void
    {
        require_once __DIR__ . '/../adaptateurs/EmetteurCarte.php';
        $compte = $this->compte($numeroCompte);
        if (!$compte->estActif()) {
            throw new DomaineException('Le compte doit être actif pour recevoir une carte.');
        }
        if ($this->app->carteRepository->trouverParCompte($compte->getIdCompte()) !== null) {
            throw new DomaineException('Ce compte a déjà une carte bancaire.');
        }
        for ($essai = 1; ; $essai++) {
            try {
                $this->app->carteRepository->sauvegarder(
                    new CarteBancaire(new NumeroCarte(EmetteurCarte::numero()), new Cvv(EmetteurCarte::cvv()), $compte)
                );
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
        $compte = $this->compte($numeroCompte);
        $carte = $this->app->carteRepository->trouverParCompte($compte->getIdCompte())
            ?? throw new DomaineException('Ce compte n\'a pas de carte.');
        if ($carte->getEtat()->getEtat() === EtatCarte::EXPIREE || $carte->estExpiree()) {
            throw new DomaineException('Cette carte est expirée : elle ne peut plus être modifiée.');
        }
        match (strtoupper($etat)) {
            'ACTIF', EtatCarte::ACTIF => $carte->activer(),
            'INACTIF', EtatCarte::INACTIF => $carte->desactiver(),
            default => throw new DomaineException('État de carte inconnu.'),
        };
        $this->app->carteRepository->sauvegarder($carte);
    }

    // ───────────── outils ─────────────

    private function compte(string $numeroCompte): Compte
    {
        return $this->app->compteRepository->trouverParNumero($numeroCompte) ?? throw new DomaineException('Compte introuvable.');
    }

    /** Comptes non clôturés d'un client (tolère les deux écritures CLOTURE / CLOTURER). */
    private function compterComptesOuverts(int $clientId): int
    {
        $n = 0;
        foreach ($this->app->lectures->listerComptes($clientId) as $c) {
            if (!in_array(strtoupper($c['etat']), ['CLOTURE', 'CLOTURER'], true)) {
                $n++;
            }
        }
        return $n;
    }
}
