<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/infrastructure/composition/Composition.php';

try {
    echo "=== 1. Assemblage de l'infrastructure (Composition) ===\n";
    $app = Composition::construire();
    echo "OK : Connexion à systeme_bancaire réussie.\n\n";

    // Suffixe aléatoire pour pouvoir relancer le test plusieurs fois sans doublon UNIQUE
    $suffixe = (string) random_int(1000, 9999);

    echo "=== 2. Création et relecture d'un Client ===\n";
    $nouveauClient = new Client(
        'Test Client ' . $suffixe,
        new EmailClient("client{$suffixe}@test.ml"),
        new DateNaissanceClient(new DateTime('2000-05-15')),
        new TelClient('7012' . $suffixe), // Ajuste le format si TelClient attend +223...
        'Lafiabougou, Bamako'
    );

    $idClient = $app->clientRepository->sauvegarder($nouveauClient);
    $clientRelu = $app->clientRepository->trouverParId($idClient);
    echo "OK : " . $clientRelu . "\n\n";

    echo "=== 3. Création et relecture d'un Compte ===\n";
    $nouveauCompte = new Compte(
        new TypeCompte('COURANT'),
        $clientRelu
    );

    $idCompte = $app->compteRepository->sauvegarder($nouveauCompte);
    $compteRelu = $app->compteRepository->trouverParId($idCompte);
    echo "OK : " . $compteRelu . "\n\n";

    /*echo "=== 3 bis. Création et relecture d'une Carte Bancaire ===\n";
    $nouvelleCarte = new CarteBancaire(
        new NumeroCarte('453201511283' . $suffixe), // 16 chiffres
        new Cvv('123'),
        $compteRelu
    );

    $idCarte = $app->carteRepository->sauvegarder($nouvelleCarte);
    $carteRelue = $app->carteRepository->trouverParId($idCarte);
    echo "OK : " . $carteRelue . "\n\n";*/

    echo "=== 4. Dépôt de 50 000 dans une transaction SQL (UnitOfWork) ===\n";
    $idTransaction = $app->unitOfWork->executerDansTransaction(function () use ($app, $compteRelu): int {
        $montant = 50000;

        $compteRelu->deposer($montant);
        $app->compteRepository->sauvegarder($compteRelu);

        $transaction = new Transaction(
            new TypeTransaction('DEPOT'),
            'Premier dépôt de test',
            $compteRelu,
            new MontantTransaction($montant)
        );

        return $app->transactionRepository->ajouter($transaction);
    });

    $compteApresDepot = $app->compteRepository->trouverParId($idCompte);
    $transactionRelue = $app->transactionRepository->trouverParId($idTransaction);
    echo "OK : " . $compteApresDepot . "\n";
    echo "OK : " . $transactionRelue . "\n\n";

    echo "=== 5. Vérification des LecturesBancaires ===\n";
    $stats = $app->lectures->statistiquesGlobales();
    print_r($stats);

    echo "\nTOUS LES TESTS INFRASTRUCTURE SONT PASSES.\n";
} catch (Throwable $e) {
    echo "\nERREUR DETECTEE :\n";
    echo $e->getMessage() . "\n";
    echo "Fichier : " . $e->getFile() . " (ligne " . $e->getLine() . ")\n";
}