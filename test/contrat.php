<?php
/**
 * Tests de CONTRAT : vérifient qu'une implémentation de BanqueServiceInterface se comporte comme promis
 * (formats de données + règles métier). Lancer :
 *     php tests/contrat.php [simule | sqlite | mysql]      (défaut : simule)
 */
require_once __DIR__ . '/../src/presentation/contrats/BanqueServiceInterface.php';
$mode = $argv[1] ?? 'simule';
$banque = (require __DIR__ . '/fabrique.php')($mode);
echo "Mode : $mode\n";

$ok = 0; $ko = 0;
function verifier(string $nom, bool $condition, ?string $indice = null): void {
    global $ok, $ko;
    $condition ? $ok++ : $ko++;
    echo ($condition ? '  OK     ' : '  ECHEC  ') . $nom . ($condition || !$indice ? '' : "\n           ↳ $indice") . PHP_EOL;
}
/** Vrai si l'appel est refusé (exception lisible). $fragment : texte attendu dans le message. */
function refuse(callable $f, string $fragment = ''): bool {
    try { $f(); } catch (BanqueException | DomainException | InvalidArgumentException $e) {
        return $fragment === '' || stripos($e->getMessage(), $fragment) !== false;
    }
    return false;
}
/** Exécute une étape et retourne [résultat, message d'erreur éventuel] sans interrompre les tests. */
function tenter(callable $f): array {
    try { return [$f(), null]; } catch (Throwable $e) {
        return [null, $e->getMessage() . ($e instanceof BanqueException && $e->detail ? ' [' . $e->detail . ']' : '')];
    }
}

$u = uniqid();
$naissance = fn(int $ans) => (new DateTime("-$ans years -1 day"))->format('Y-m-d');
$donnees = fn(string $nom, int $age) => [
    'nom' => $nom, 'email' => "$u-" . strtolower($nom) . '@test.ml', 'telephone' => '7' . random_int(1000000, 9999999),
    'adresse' => 'Bamako', 'dateNaissance' => $naissance($age),
];

echo "Clients\n";
verifier('refuse un client de 17 ans', refuse(fn() => $banque->creerClient($donnees('Mineur', 17)), 'majeur'));
$majeur = $donnees('Majeur', 30);
$id = $banque->creerClient($majeur);
verifier('crée un client majeur (id entier)', is_int($id));
verifier('client de exactement 18 ans accepté', is_int($banque->creerClient($donnees('Limite', 18))));
verifier('refuse un email déjà utilisé', refuse(fn() => $banque->creerClient(['telephone' => '7' . random_int(1000000, 9999999)] + $majeur), 'email'));
verifier('refuse un téléphone déjà utilisé', refuse(fn() => $banque->creerClient(['email' => "autre-$u@test.ml"] + $majeur), 'téléphone'));
verifier('refuse un email invalide', refuse(fn() => $banque->creerClient(['email' => 'pas-un-email'] + $donnees('Faux', 30))));
$trouves = $banque->listerClients($u . '-majeur');
verifier('la recherche retrouve le client', count($trouves) === 1 && $trouves[0]['id'] === $id);
$cles = ['id','nom','email','telephone','adresse','dateNaissance','statut','nbComptes'];
verifier('format client complet', array_diff($cles, array_keys($trouves[0] ?? [])) === []);
verifier('client neuf : ACTIF, 0 compte', ($trouves[0]['statut'] ?? '') === 'ACTIF' && ($trouves[0]['nbComptes'] ?? -1) === 0);

echo "Comptes\n";
[$num, $err] = tenter(fn() => $banque->creerCompte($id, 'COURANT'));
verifier('ouvre un compte', is_string($num), $err);
$c = $num ? $banque->consulterCompte($num) : null;
verifier('numéro au format CMPT-aaaa-xxxx', $num && preg_match('/^CMPT-[0-9]{4}-[0-9a-fA-F]+$/', $num) === 1);
verifier('compte neuf : solde 0, ACTIF, sans carte', $c && $c['solde'] === 0 && $c['etat'] === 'ACTIF' && $c['carte'] === null);
verifier('format compte complet', $c && array_diff(['numero','clientId','clientNom','type','solde','etat','carte'], array_keys($c)) === []);
verifier('plusieurs comptes pour un même client', ($e2 = $banque->creerCompte($id, 'EPARGNE')) !== $num && count($banque->listerComptes($id)) === 2);
verifier('nbComptes du client = 2', $banque->listerClients($u . '-majeur')[0]['nbComptes'] === 2);
verifier('refuse un type de compte inconnu', refuse(fn() => $banque->creerCompte($id, 'PLATINE')));
verifier('compte introuvable → null', $banque->consulterCompte('CMPT-0000-0') === null);

echo "Limite de 5 comptes\n";
$idLimite = $banque->creerClient($donnees('Cinq', 40));
for ($i = 0; $i < 5; $i++) { $banque->creerCompte($idLimite, 'COURANT'); }
verifier('5 comptes ouverts', count($banque->listerComptes($idLimite)) === 5);
verifier('le 6e compte est refusé', refuse(fn() => $banque->creerCompte($idLimite, 'COURANT'), 'limite'));

echo "Dépôt et retrait\n";
[, $err] = tenter(fn() => $banque->deposer($num, 50000, 'Alimentation du compte'));
verifier('alimente le compte neuf de 50 000', $err === null, $err);
[, $err] = tenter(fn() => $banque->deposer($num, 10000, 'Salaire'));
verifier('dépôt de 10 000', $err === null, $err);
[, $err] = tenter(fn() => $banque->retirer($num, 5000));
verifier('retrait de 5 000', $err === null, $err);
verifier('solde = 55 000', ($banque->consulterCompte($num)['solde'] ?? 0) === 55000);
verifier('refuse un retrait supérieur au solde', refuse(fn() => $banque->retirer($num, 900000), 'insuffisant'));
verifier('refuse un montant nul', refuse(fn() => $banque->deposer($num, 0)));
verifier('refuse un montant négatif', refuse(fn() => $banque->retirer($num, -5)));
verifier('refuse un montant sous 5 000', refuse(fn() => $banque->deposer($num, 1000), '5 000'));
verifier('refuse un montant au-dessus de 5 000 000', refuse(fn() => $banque->deposer($num, 6000000), '5 000 000'));
verifier('le solde n\'a pas bougé après les refus', ($banque->consulterCompte($num)['solde'] ?? 0) === 55000);
$tr = $banque->listerTransactions($num);
verifier('historique : 3 mouvements, le plus récent d\'abord', count($tr) === 3 && ($tr[0]['type'] ?? '') === 'RETRAIT' && ($tr[0]['montant'] ?? 0) === 5000);
verifier('format transaction complet', $tr && array_diff(['id','type','montant','motif','date','numeroCompte'], array_keys($tr[0])) === []);
verifier('chaque opération a un motif', count(array_filter(array_column($tr, 'motif'), fn($m) => trim($m) !== '')) === count($tr));

echo "Cartes\n";
[$carte, $err] = tenter(fn() => $banque->associerCarte($num));
verifier('crée une carte', is_array($carte), $err);
verifier('numéro masqué (3 premiers et 4 derniers chiffres), aucun CVV exposé', $carte && preg_match('/^\d{3}\* \*{4} \*{4} \d{4}$/', $carte['numeroMasque']) === 1 && !array_key_exists('cvv', $carte) && !array_key_exists('ccv', $carte));
require_once __DIR__ . '/../src/presentation/adaptateurs/EmetteurCarte.php';
$generes = array_map(fn() => EmetteurCarte::numero(), range(1, 200));
verifier('numéros générés : format XXXX-XXXX-XXXX-XXXX, clé de Luhn valide, tous différents',
    count(array_filter($generes, fn($n) => preg_match('/^(\d{4}-){3}\d{4}$/', $n) === 1 && EmetteurCarte::luhnValide($n))) === 200 && count(array_unique($generes)) === 200);
verifier('CVV généré : 3 chiffres', preg_match('/^\d{3}$/', EmetteurCarte::cvv()) === 1);
verifier('la carte apparaît dans la liste des comptes', ($banque->consulterCompte($num)['carte']['numeroMasque'] ?? '') === ($carte['numeroMasque'] ?? null));
verifier('refuse une 2e carte sur le même compte', refuse(fn() => $banque->associerCarte($num), 'déjà'));
[, $err] = tenter(fn() => $banque->changerEtatCarte($num, 'INACTIF'));
verifier('carte bloquée', $err === null && ($banque->consulterCompte($num)['carte']['etat'] ?? '') === 'INACTIF', $err);
[, $err] = tenter(fn() => $banque->changerEtatCarte($num, 'ACTIF'));
verifier('carte réactivée', $err === null && ($banque->consulterCompte($num)['carte']['etat'] ?? '') === 'ACTIF', $err);
verifier('refuse de bloquer une carte inexistante', refuse(fn() => $banque->changerEtatCarte($e2, 'INACTIF')));

echo "États du compte et du client\n";
[, $err] = tenter(fn() => $banque->changerEtatCompte($num, 'GELER'));
verifier('gèle le compte', $err === null && ($banque->consulterCompte($num)['etat'] ?? '') === 'GELER', $err);
verifier('compte gelé : dépôt refusé', refuse(fn() => $banque->deposer($num, 5000)));
verifier('compte gelé : retrait refusé', refuse(fn() => $banque->retirer($num, 5000)));
[, $err] = tenter(fn() => $banque->changerEtatCompte($num, 'ACTIF'));
verifier('réactive le compte', $err === null && ($banque->consulterCompte($num)['etat'] ?? '') === 'ACTIF', $err);
verifier('clôture refusée si le solde n\'est pas nul', refuse(fn() => $banque->changerEtatCompte($num, 'CLOTURER'), 'solde'));
$banque->retirer($num, 55000);
[, $err] = tenter(fn() => $banque->changerEtatCompte($num, 'CLOTURER'));
verifier('clôture le compte', $err === null && ($banque->consulterCompte($num)['etat'] ?? '') === 'CLOTURER', $err);
verifier('compte clôturé : plus de réactivation', refuse(fn() => $banque->changerEtatCompte($num, 'ACTIF')));
verifier('un compte clôturé libère une place (nbComptes = 1)', $banque->listerClients($u . '-majeur')[0]['nbComptes'] === 1);
[, $err] = tenter(fn() => $banque->changerStatutClient($id, 'SUSPENDU'));
verifier('suspend le client', $err === null && ($banque->listerClients($u . '-majeur')[0]['statut'] ?? '') === 'SUSPENDU', $err);
verifier('client suspendu : ouverture de compte refusée', refuse(fn() => $banque->creerCompte($id, 'COURANT')));
[, $err] = tenter(fn() => $banque->changerStatutClient($id, 'ACTIF'));
verifier('réactive le client', $err === null && ($banque->listerClients($u . '-majeur')[0]['statut'] ?? '') === 'ACTIF', $err);
verifier('client réactivé : ouverture acceptée', is_string($banque->creerCompte($id, 'COURANT')));

echo PHP_EOL . "$ok réussis, $ko échecs" . PHP_EOL;
exit($ko === 0 ? 0 : 1);
