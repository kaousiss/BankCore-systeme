<?php
/**
 * Point d'entrée unique (front controller) de la couche présentation.
 * Lancer en local :  php -S localhost:8000 -t public
 */
declare(strict_types=1);
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Afficher le détail technique des erreurs (SQL, fichier) sous les messages. Mettre false pour la soutenance.
define('BANQUE_DEBUG', false);

$racine = __DIR__ . '/../src';
require $racine . '/presentation/BanqueControleur.php';

// ─────────────────────────────────────────────────────────────────────────
// ASSEMBLAGE : vraie pile si la base répond, sinon mode démonstration (données fictives).
// ─────────────────────────────────────────────────────────────────────────
$banque = null;
if (is_file($racine . '/infrastructure/composition/Composition.php')) {
    try {
        require_once $racine . '/infrastructure/composition/Composition.php';
        $app = Composition::construire();

        // Écritures : le vrai BanqueUseCase (Application) dès que l'infrastructure implémente ses ports ;
        // sinon la proposition provisoire (à supprimer une fois les couches alignées).
        $cas = null;
        $bootstrap = $racine . '/core/application/bootstrap.php';
        if (is_file($bootstrap)) {
            require_once $bootstrap;
            $consultation = $app->consultation ?? $app->lectures ?? null;   // le port de lecture (LecturesBancaires)
            if (class_exists('BanqueUseCase') && method_exists('BanqueUseCase', 'effectuerDepot')
                && $app->clientRepository instanceof ClientRepository
                && $app->compteRepository instanceof CompteRepository
                && $app->carteRepository instanceof CarteBancaireRepository
                && $app->transactionRepository instanceof TransactionRepository
                && $consultation instanceof ConsultationPort) {
                require_once $racine . '/presentation/adaptateurs/CasUsageApplication.php';
                require_once $racine . '/presentation/pont_provisoire/BanqueUseCaseProposition.php';
                $cas = new CasUsageApplication(
                    $app->banqueUseCase ?? new BanqueUseCase($app->clientRepository, $app->compteRepository,
                        $app->carteRepository, $app->transactionRepository, $consultation),
                    $app,
                    new BanqueUseCaseProposition($app)   // complément : gel, clôture, suspension, réactivation de carte
                );
                Vue::$saisieMotif = $cas->accepteMotif();
            }
        }
        if ($cas === null) {
            require_once $racine . '/presentation/pont_provisoire/BanqueUseCaseProposition.php';
            $cas = new BanqueUseCaseProposition($app);
        }
        require_once $racine . '/presentation/adaptateurs/BanqueServiceReel.php';
        $banque = new BanqueServiceReel($app, $cas);
        $banque->listerClients();   // sonde : la base répond-elle et le schéma est-il là ?
    } catch (Throwable $e) {
        $banque = null;
        Vue::$bandeau = 'Mode démonstration : la base de données n’est pas joignable, les données affichées sont fictives.'
            . (BANQUE_DEBUG ? ' <small class="detail-technique">' . Vue::e($e->getMessage()) . '</small>' : '');
    }
}
if ($banque === null && !is_file($racine . '/infrastructure/composition/Composition.php')) {
    // Aucune tentative de connexion : l'infrastructure de l'équipe n'est pas là où le site la cherche.
    Vue::$bandeau = 'Mode démonstration : le code de l’infrastructure est introuvable, la base n’est donc pas utilisée. '
        . '<small class="detail-technique">Fichier cherché : ' . Vue::e((string)(realpath($racine) ?: $racine)) . '/infrastructure/composition/Composition.php. '
        . 'Le dossier « public » de ce site doit se trouver à côté du dossier « src » qui contient « infrastructure » et « core ».</small>';
}
if ($banque === null) {
    require $racine . '/presentation/provisoire/BanqueServiceSimule.php';
    $banque = new BanqueServiceSimule();
    Vue::$bandeau ??= 'Mode démonstration : aucune base de données branchée, les données affichées sont fictives.';
}

$controleur = new BanqueControleur($banque);

$routes = [
    'GET:connexion'        => 'connexion',
    'POST:connexion'       => 'connexionTenter',
    'POST:deconnexion'     => 'deconnexion',
    'GET:accueil'          => 'accueil',
    'GET:clients'          => 'clients',
    'GET:client-nouveau'   => 'clientNouveau',
    'POST:client-nouveau'  => 'clientEnregistrer',
    'POST:client-statut'   => 'clientStatut',
    'GET:comptes'          => 'comptes',
    'GET:compte-nouveau'   => 'compteNouveau',
    'POST:compte-nouveau'  => 'compteEnregistrer',
    'GET:compte'           => 'compteDetail',
    'GET:cartes'           => 'cartes',
    'GET:carte-nouveau'    => 'carteNouveau',
    'POST:carte-nouveau'   => 'carteEnregistrer',
    'POST:compte-etat'     => 'compteEtat',
    'POST:carte-etat'      => 'carteEtat',
    'GET:operations'       => 'operations',
    'POST:depot'           => 'deposer',
    'POST:retrait'         => 'retirer',
    'GET:transactions'     => 'transactions',
];

$cle = $_SERVER['REQUEST_METHOD'] . ':' . ($_GET['page'] ?? 'accueil');
if (!isset($routes[$cle])) {
    http_response_code(404);
    echo 'Page introuvable.';
    exit;
}
// Barrière : tant qu'on n'est pas connecté, seule la page de connexion est accessible.
$page = $_GET['page'] ?? 'accueil';
if (!Authentification::connecte() && $page !== 'connexion') {
    header('Location: ' . Vue::url('connexion'));
    exit;
}
try {
    $controleur->{$routes[$cle]}();
} catch (Throwable $e) {   // panne inattendue (base tombée en cours de route...) : page d'erreur propre
    error_log((string)$e);
    http_response_code(500);
    Vue::rendre('erreur', ['message' => 'Une erreur technique est survenue.', 'detail' => get_class($e) . ' : ' . $e->getMessage()], 'Erreur technique');
}
