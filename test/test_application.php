<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/infrastructure/composition/Composition.php';

try {
    echo "=== 0. Assemblage du système (Composition) ===\n";
    $app = Composition::construire();
    $useCase = $app->banqueUseCase;
    echo "OK : BanqueUseCase prêt.\n\n";

    // Suffixe aléatoire (4 chiffres) pour pouvoir relancer le test sans doublon UNIQUE
    $suffixe = (string) random_int(1000, 9999);

    echo "=== UC-01 : Inscrire un client ===\n";
    $client = $useCase->inscrireClient(
        'Client Test ' . $suffixe,
        "client{$suffixe}@banque.ml",
        '1998-06-20',
        '7012' . $suffixe,
        'Lafiabougou, Bamako'
    );
    echo "OK : " . $client . "\n\n";

    echo "=== UC-02 : Ouvrir un compte ===\n";
    $compte = $useCase->ouvrirCompte($client->getId(), 'COURANT');
    echo "OK : " . $compte . "\n\n";

    echo "=== UC-03 : Émettre une carte bancaire ===\n";
    $carte = $useCase->emettreCarte(
        $compte->getIdCompte(),
        "4532-0151-1283-{$suffixe}",
        '123'
    );
    echo "OK : " . $carte . "\n\n";

    echo "=== UC-04 : Effectuer un dépôt de 50 000 FCFA ===\n";
    $depot = $useCase->effectuerDepot($compte->getIdCompte(), 50000);
    echo "OK : " . $depot . "\n\n";

    echo "=== UC-05 : Effectuer un retrait de 15 000 FCFA ===\n";
    $retrait = $useCase->effectuerRetrait($compte->getIdCompte(), 15000);
    echo "OK : " . $retrait . "\n\n";

    echo "=== UC-06a : Consulter le solde ===\n";
    $solde = $useCase->consulterSolde($compte->getIdCompte());
    echo "OK : Solde actuel = {$solde} FCFA (attendu : 35000)\n\n";

    echo "=== UC-06b : Consulter l'historique des transactions ===\n";
    $transactions = $useCase->consulterTransactions($compte->getIdCompte());
    echo "OK : " . count($transactions) . " transaction(s) trouvée(s) :\n";
    foreach ($transactions as $t) {
        echo "  - " . $t . "\n";
    }
    echo "\n";

    echo "=== Bloquer la carte bancaire ===\n";
    $carteBloquee = $useCase->bloquerCarte($carte->getIdCarte());
    echo "OK : " . $carteBloquee . "\n\n";

    echo "=== Statistiques globales (LecturesBancaires) ===\n";
    print_r($app->lectures->statistiquesGlobales());

    echo "\nTOUS LES CAS D'UTILISATION DU SYSTEME SONT PASSES.\n";
} catch (Throwable $e) {
    echo "\nERREUR DETECTEE :\n";
    echo $e->getMessage() . "\n";
    echo "Fichier : " . $e->getFile() . " (ligne " . $e->getLine() . ")\n";
}