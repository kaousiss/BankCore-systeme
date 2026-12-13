<?php
require_once __DIR__ . '/Vue.php';
require_once __DIR__ . '/Authentification.php';
require_once __DIR__ . '/contrats/BanqueServiceInterface.php';

/**
 * Contrôleur de la couche présentation (rôle « Boundary » du cours).
 * Il lit la requête HTTP, valide la FORME des champs, appelle le service
 * applicatif, puis choisit la vue. AUCUNE règle métier ici (âge, solde...) :
 * elles sont dans le domaine, la présentation affiche seulement leur refus.
 */
final class BanqueControleur
{
    public function __construct(private BanqueServiceInterface $banque) {}

    // ------------------------------ pages (GET) ---------------------------

    public function accueil(): void
    {
        $comptes = $this->banque->listerComptes();
        Vue::rendre('accueil', [
            'nbClients' => count($this->banque->listerClients()),
            'nbComptes' => count($comptes),
            'totalSoldes' => array_sum(array_column($comptes, 'solde')),
            'nbCartes' => count(array_filter($comptes, fn($c) => $c['carte'] !== null)),
            'transactions' => $this->banque->listerTransactions(null, 5),
        ], 'Tableau de bord');
    }

    public function clients(): void
    {
        $q = $this->lire('q');
        $statut = $this->parmi('statut', BanqueServiceInterface::STATUTS_CLIENT);
        $clients = $this->banque->listerClients($q);
        if ($statut !== '') {
            $clients = array_values(array_filter($clients, fn($c) => $c['statut'] === $statut));
        }
        Vue::rendre('clients', ['clients' => $clients, 'q' => $q, 'statut' => $statut], 'Clients');
    }

    public function clientNouveau(): void
    {
        Vue::rendre('client_form', [], 'Nouveau client');
    }

    public function comptes(): void
    {
        $clientId = isset($_GET['client']) ? (int)$_GET['client'] : null;
        $q = $this->lire('q');
        $type = $this->parmi('type', BanqueServiceInterface::TYPES_COMPTE);
        $etat = $this->parmi('etat', BanqueServiceInterface::ETATS_COMPTE);
        $carte = $this->parmi('carte', ['avec', 'sans']);
        $comptes = array_values(array_filter(
            $this->banque->listerComptes($clientId),
            fn($c) => ($q === '' || $this->contient($c['numero'] . ' ' . $c['clientNom'], $q))
                && ($type === '' || $c['type'] === $type)
                && ($etat === '' || $c['etat'] === $etat)
                && ($carte === '' || ($carte === 'avec') === ($c['carte'] !== null))
        ));
        Vue::rendre('comptes', [
            'comptes' => $comptes, 'filtre' => $clientId,
            'q' => $q, 'type' => $type, 'etat' => $etat, 'carte' => $carte,
        ], 'Comptes');
    }

    /** Onglet Cartes : une carte = un compte qui en possède une (le CVV n'existe pas côté présentation). */
    public function cartes(): void
    {
        $q = $this->lire('q');
        $etat = $this->parmi('etat', BanqueServiceInterface::ETATS_CARTE);
        $type = $this->parmi('type', BanqueServiceInterface::TYPES_COMPTE);
        $toutes = array_values(array_filter($this->banque->listerComptes(), fn($c) => $c['carte'] !== null));
        $cartes = array_values(array_filter(
            $toutes,
            fn($c) => ($q === '' || $this->contient($c['clientNom'] . ' ' . $c['numero'] . ' ' . $c['carte']['numeroMasque'], $q))
                && ($etat === '' || $c['carte']['etat'] === $etat)
                && ($type === '' || $c['type'] === $type)
        ));
        Vue::rendre('cartes', ['cartes' => $cartes, 'total' => count($toutes), 'q' => $q, 'etat' => $etat, 'type' => $type], 'Cartes');
    }

    public function carteNouveau(): void
    {
        $eligibles = array_values(array_filter(
            $this->banque->listerComptes(),
            fn($c) => $c['etat'] === 'ACTIF' && $c['carte'] === null
        ));
        Vue::rendre('carte_form', [
            'eligibles' => $eligibles,
            'compteChoisi' => (string)($_GET['compte'] ?? ''),
        ], 'Créer une carte');
    }

    public function compteNouveau(): void
    {
        Vue::rendre('compte_form', [
            'clients' => $this->banque->listerClients(),
            'types' => BanqueServiceInterface::TYPES_COMPTE,
            'clientPreselectionne' => (int)($_GET['client'] ?? 0),
        ], 'Ouvrir un compte');
    }

    public function compteDetail(): void
    {
        $numero = (string)($_GET['numero'] ?? '');
        $compte = $this->banque->consulterCompte($numero);
        if ($compte === null) {
            Vue::flash('erreur', 'Compte introuvable.');
            $this->aller('comptes');
        }
        Vue::rendre('compte_detail', [
            'compte' => $compte,
            'transactions' => $this->banque->listerTransactions($numero, 50),
        ], 'Compte ' . $numero);
    }

    public function operations(): void
    {
        Vue::rendre('operations', [
            'comptes' => $this->banque->listerComptes(),
            'compteChoisi' => (string)($_GET['compte'] ?? ''),
        ], 'Dépôt et retrait');
    }

    public function transactions(): void
    {
        $q = $this->lire('q');
        $type = $this->parmi('type', ['DEPOT', 'RETRAIT']);
        $du = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->lire('du')) ? $this->lire('du') : '';
        $au = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->lire('au')) ? $this->lire('au') : '';
        $transactions = array_values(array_filter(
            $this->banque->listerTransactions(null, 200),
            fn($t) => ($q === '' || $this->contient($t['numeroCompte'] . ' ' . $t['motif'], $q))
                && ($type === '' || $t['type'] === $type)
                && ($du === '' || substr($t['date'], 0, 10) >= $du)
                && ($au === '' || substr($t['date'], 0, 10) <= $au)
        ));
        Vue::rendre('transactions', [
            'transactions' => $transactions, 'q' => $q, 'type' => $type, 'du' => $du, 'au' => $au,
            'filtresActifs' => ($q . $type . $du . $au) !== '',
        ], 'Transactions');
    }

    // ----------------------------- actions (POST) -------------------------

    public function clientEnregistrer(): void
    {
        $this->agir('client-nouveau', function () {
            $d = [
                'nom' => $this->texte('nom'),
                'email' => $this->texte('email'),
                'telephone' => preg_replace('/\s+/', '', $this->texte('telephone')),
                'adresse' => $this->texte('adresse'),
                'dateNaissance' => $this->texte('dateNaissance'),
            ];
            foreach (['nom' => 'le nom', 'email' => 'l\'email', 'telephone' => 'le téléphone',
                      'adresse' => 'l\'adresse', 'dateNaissance' => 'la date de naissance'] as $k => $lib) {
                if ($d[$k] === '') {
                    throw new BanqueException("Veuillez renseigner $lib.");
                }
            }
            if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                throw new BanqueException('L\'email saisi n\'est pas valide.');
            }
            if (!preg_match('/^\d{8,10}$/', $d['telephone'])) {
                throw new BanqueException('Le téléphone doit contenir 8 à 10 chiffres.');
            }
            if (!DateTime::createFromFormat('Y-m-d', $d['dateNaissance'])) {
                throw new BanqueException('La date de naissance est invalide.');
            }
            $this->banque->creerClient($d);
            Vue::flash('succes', 'Client « ' . $d['nom'] . ' » enregistré. Vous pouvez maintenant lui ouvrir un compte.');
            return 'clients';
        });
    }

    public function compteEnregistrer(): void
    {
        $this->agir('compte-nouveau', function () {
            $clientId = (int)($_POST['client'] ?? 0);
            if ($clientId <= 0) {
                throw new BanqueException('Choisissez un client.');
            }
            $type = $this->texte('type');
            $num = $this->banque->creerCompte($clientId, $type);
            Vue::flash('succes', "Compte $num ouvert.");
            return ['compte', ['numero' => $num]];
        });
    }

    public function deposer(): void
    {
        $this->agir('operations', function () {
            $num = $this->texte('compte');
            $this->banque->deposer($num, $this->montant('montant'), $this->texte('motif'));
            Vue::flash('succes', 'Dépôt enregistré.');
            return ['compte', ['numero' => $num]];
        }, ['compte' => $_POST['compte'] ?? '']);
    }

    public function retirer(): void
    {
        $this->agir('operations', function () {
            $num = $this->texte('compte');
            $this->banque->retirer($num, $this->montant('montant'), $this->texte('motif'));
            Vue::flash('succes', 'Retrait enregistré.');
            return ['compte', ['numero' => $num]];
        }, ['compte' => $_POST['compte'] ?? '']);
    }

    public function carteEnregistrer(): void
    {
        $num = $this->texte('compte');
        $this->agir('carte-nouveau', function () use ($num) {
            if ($num === '') {
                throw new BanqueException('Choisissez un compte.');
            }
            $carte = $this->banque->associerCarte($num);
            Vue::flash('succes', 'Carte ' . str_replace('*', '•', $carte['numeroMasque']) . ' créée.');
            return ['compte', ['numero' => $num]];
        }, ['compte' => $num]);
    }

    // ───────────── Connexion ─────────────

    public function connexion(): void
    {
        if (Authentification::connecte()) {
            $this->aller('accueil');
        }
        Vue::rendreSeul('connexion', [], 'Connexion');
    }

    public function connexionTenter(): void
    {
        try {
            if (!Vue::jetonValide()) {
                throw new BanqueException('Session expirée, veuillez réessayer.');
            }
            Authentification::connecter($this->texte('nom'), (string)($_POST['motdepasse'] ?? ''));
        } catch (BanqueException $e) {
            Vue::flash('erreur', $e->getMessage());
            Vue::memoriserSaisie(['nom' => $this->texte('nom')]);   // jamais le mot de passe
            $this->aller('connexion');
        }
        $this->aller('accueil');
    }

    public function deconnexion(): void
    {
        if (Vue::jetonValide()) {
            Authentification::deconnecter();
            Vue::flash('succes', 'Vous êtes déconnecté.');
        }
        $this->aller('connexion');
    }

    public function clientStatut(): void
    {
        $this->agir('clients', function () {
            $statut = $this->texte('statut');
            $this->banque->changerStatutClient((int)($_POST['client'] ?? 0), $statut);
            Vue::flash('succes', $statut === 'SUSPENDU' ? 'Client suspendu.' : 'Client réactivé.');
            return 'clients';
        });
    }

    public function compteEtat(): void
    {
        $num = $this->texte('compte');
        $this->agir('compte', function () use ($num) {
            $etat = $this->texte('etat');
            $this->banque->changerEtatCompte($num, $etat);
            Vue::flash('succes', ['ACTIF' => 'Compte réactivé.', 'GELER' => 'Compte gelé.', 'CLOTURER' => 'Compte clôturé.'][$etat] ?? 'Compte mis à jour.');
            return ['compte', ['numero' => $num]];
        }, ['numero' => $num]);
    }

    public function carteEtat(): void
    {
        $num = $this->texte('compte');
        $this->agir('compte', function () use ($num) {
            $etat = $this->texte('etat');
            $this->banque->changerEtatCarte($num, $etat);
            Vue::flash('succes', $etat === 'INACTIF' ? 'Carte bloquée.' : 'Carte activée.');
            return ['compte', ['numero' => $num]];
        }, ['numero' => $num]);
    }

    // ------------------------------ outils --------------------------------

    /**
     * Exécute une action POST : contrôle CSRF, capture des erreurs métier,
     * redirection (PRG). $retourErreur = page où revenir en cas d'échec.
     */
    private function agir(string $retourErreur, callable $action, array $paramsErreur = []): void
    {
        try {
            if (!Vue::jetonValide()) {
                throw new BanqueException('Session expirée, veuillez réessayer.');
            }
            $cible = $action();
            [$page, $params] = is_array($cible) ? $cible : [$cible, []];
            $this->aller($page, $params);
        } catch (BanqueException | DomainException | InvalidArgumentException $e) {
            Vue::flash('erreur', $e->getMessage(), $e instanceof BanqueException ? $e->detail : null);
            Vue::memoriserSaisie($_POST);
            $this->aller($retourErreur, $paramsErreur);
        }
    }

    private function aller(string $page, array $params = []): never
    {
        header('Location: ' . Vue::url($page, $params));
        exit;
    }

    /** Valeur d'un filtre (GET) nettoyée. */
    private function lire(string $champ): string
    {
        return trim((string)($_GET[$champ] ?? ''));
    }

    /** Valeur d'un filtre acceptée seulement si elle figure dans la liste ; sinon '' (= pas de filtre). */
    private function parmi(string $champ, array $autorises): string
    {
        $v = $this->lire($champ);
        return in_array($v, $autorises, true) ? $v : '';
    }

    private function contient(string $texte, string $recherche): bool
    {
        return mb_stripos($texte, $recherche) !== false;
    }

    private function texte(string $champ): string
    {
        return trim((string)($_POST[$champ] ?? ''));
    }

    private function montant(string $champ, bool $zeroPermis = false): int
    {
        $brut = preg_replace('/[\s.]/', '', $this->texte($champ));
        if ($brut === '' && $zeroPermis) {
            return 0;
        }
        if (!ctype_digit($brut) || (!$zeroPermis && (int)$brut === 0)) {
            throw new BanqueException('Saisissez un montant entier en FCFA, supérieur à 0.');
        }
        return (int)$brut;
    }
}
