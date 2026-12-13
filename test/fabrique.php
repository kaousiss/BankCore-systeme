<?php
/**
 * Fournit le service à tester selon le mode :
 *   simule         service simulé (aucune base)
 *   sqlite         vraie pile (domaine + dépôts + lectures + BanqueUseCase) sur SQLite, avec un schéma équivalent à schema.sql
 *   mysql          vraie pile sur la vraie base MySQL (Composition) — à lancer sur votre machine
 * Les écritures passent par le vrai BanqueUseCase (+ complément provisoire pour gel, clôture, suspension, réactivation de carte).
 */
require_once __DIR__ . '/../src/presentation/contrats/BanqueServiceInterface.php';

return function (string $mode): BanqueServiceInterface {
    if ($mode === 'simule') {
        $_SESSION = [];
        require_once __DIR__ . '/../src/presentation/provisoire/BanqueServiceSimule.php';
        return new BanqueServiceSimule();
    }

    $infra = __DIR__ . '/../src/infrastructure/';
    require_once __DIR__ . '/../src/presentation/adaptateurs/BanqueServiceReel.php';
    require_once __DIR__ . '/../src/presentation/pont_provisoire/BanqueUseCaseProposition.php';
    require_once __DIR__ . '/../src/presentation/adaptateurs/CasUsageApplication.php';

    if ($mode === 'mysql') {
        require_once $infra . 'composition/Composition.php';
        $app = Composition::construire();
    } else {
        require_once __DIR__ . '/schema_sqlite.php';
        foreach (['repository/PdoUnitOfWork', 'repository/PdoClientRepository', 'repository/PdoCompteRepository',
                  'repository/PdoCarteBancaireRepository', 'repository/PdoTransactionRepository', 'lectures/LecturesBancaires'] as $f) {
            require_once $infra . $f . '.php';
        }
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec(schemaSqlite());
        // Même assemblage que Composition::construire(), sans MySQL.
        $app = new class($pdo) {
            public PdoUnitOfWork $unitOfWork;
            public PdoClientRepository $clientRepository;
            public PdoCompteRepository $compteRepository;
            public PdoCarteBancaireRepository $carteRepository;
            public PdoTransactionRepository $transactionRepository;
            public LecturesBancaires $lectures;
            public BanqueUseCase $banqueUseCase;
            public function __construct(public PDO $pdo)
            {
                $this->unitOfWork = new PdoUnitOfWork($pdo);
                $this->clientRepository = new PdoClientRepository($pdo);
                $this->compteRepository = new PdoCompteRepository($pdo, $this->clientRepository);
                $this->carteRepository = new PdoCarteBancaireRepository($pdo, $this->compteRepository);
                $this->transactionRepository = new PdoTransactionRepository($pdo, $this->compteRepository, $this->carteRepository);
                $this->lectures = new LecturesBancaires($pdo, $this->clientRepository, $this->compteRepository, $this->carteRepository, $this->transactionRepository);
                $this->banqueUseCase = new BanqueUseCase($this->clientRepository, $this->compteRepository, $this->carteRepository, $this->transactionRepository, $this->lectures);
            }
        };
    }
    // Même assemblage que public/index.php : vrai BanqueUseCase + complément pour ce qui lui manque.
    return new BanqueServiceReel($app, new CasUsageApplication($app->banqueUseCase, $app, new BanqueUseCaseProposition($app)));
};
