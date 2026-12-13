<?php
/**
 * VERSION PROVISOIRE — à supprimer quand BanqueUseCase sera prêt.
 *
 * Elle simule l'application + domaine + base en mémoire de session, uniquement
 * pour que la présentation puisse être testée seule. Les VRAIES règles métier
 * appartiennent au domaine (ne pas les recopier ailleurs).
 */

require_once __DIR__ . '/../contrats/BanqueServiceInterface.php';

class BanqueServiceSimule implements BanqueServiceInterface
{
    private array $d;

    public function __construct()
    {
        if (!isset($_SESSION['banque_simulee'])) {
            $_SESSION['banque_simulee'] = $this->donneesInitiales();
        }
        $this->d = &$_SESSION['banque_simulee'];
    }

    public function creerClient(array $donnees): int
    {
        $naissance = DateTime::createFromFormat('Y-m-d', $donnees['dateNaissance']);
        if (!$naissance || $naissance->diff(new DateTime())->y < 18) {
            throw new BanqueException('Le client doit être majeur (18 ans révolus).');
        }
        if (!filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
            throw new BanqueException('L\'email saisi n\'est pas valide.');
        }
        foreach ($this->d['clients'] as $c) {
            if (strcasecmp($c['email'], $donnees['email']) === 0) {
                throw new BanqueException('Un client avec cet email existe déjà.');
            }
            if ($c['telephone'] === $donnees['telephone']) {
                throw new BanqueException('Un client avec ce numéro de téléphone existe déjà.');
            }
        }
        $id = ++$this->d['seqClient'];
        $this->d['clients'][$id] = $donnees + ['id' => $id, 'statut' => 'ACTIF'];
        return $id;
    }

    public function listerClients(?string $recherche = null): array
    {
        $out = [];
        foreach ($this->d['clients'] as $c) {
            if ($recherche !== null && $recherche !== ''
                && stripos($c['nom'] . ' ' . $c['email'] . ' ' . $c['telephone'], $recherche) === false) {
                continue;
            }
            $c['nbComptes'] = count(array_filter($this->listerComptes($c['id']), fn($x) => $x['etat'] !== 'CLOTURER'));
            $out[] = $c;
        }
        return $out;
    }

    public function creerCompte(int $clientId, string $type): string
    {
        $client = $this->d['clients'][$clientId] ?? throw new BanqueException('Client introuvable.');
        if ($client['statut'] !== 'ACTIF') {
            throw new BanqueException('Ce client est suspendu.');
        }
        if (!in_array($type, self::TYPES_COMPTE, true)) {
            throw new BanqueException('Type de compte inconnu.');
        }
        $ouverts = count(array_filter($this->listerComptes($clientId), fn($c) => $c['etat'] !== 'CLOTURER'));
        if ($ouverts >= self::MAX_COMPTES) {
            throw new BanqueException('Ce client a atteint la limite de ' . self::MAX_COMPTES . ' comptes.');
        }
        $num = 'CMPT-2026-' . dechex(0xA1B2C0 + (++$this->d['seqCompte']));
        $this->d['comptes'][$num] = [
            'numero' => $num, 'clientId' => $clientId, 'type' => $type,
            'solde' => 0, 'etat' => 'ACTIF', 'carte' => null,
        ];
        return $num;
    }

    public function listerComptes(?int $clientId = null): array
    {
        $out = [];
        foreach ($this->d['comptes'] as $c) {
            if ($clientId !== null && $c['clientId'] !== $clientId) {
                continue;
            }
            $c['clientNom'] = $this->d['clients'][$c['clientId']]['nom'];
            $out[] = $c;
        }
        return $out;
    }

    public function consulterCompte(string $numeroCompte): ?array
    {
        foreach ($this->listerComptes() as $c) {
            if ($c['numero'] === $numeroCompte) {
                return $c;
            }
        }
        return null;
    }

    public function deposer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->verifierMontant($montant);
        $compte = &$this->compteActif($numeroCompte);
        $compte['solde'] += $montant;
        $this->journaliser($numeroCompte, 'DEPOT', $montant, $motif ?: 'Dépôt');
    }

    public function retirer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->verifierMontant($montant);
        $compte = &$this->compteActif($numeroCompte);
        if ($montant > $compte['solde']) {
            throw new BanqueException('Solde insuffisant pour ce retrait.');
        }
        $compte['solde'] -= $montant;
        $this->journaliser($numeroCompte, 'RETRAIT', $montant, $motif ?: 'Retrait');
    }

    public function associerCarte(string $numeroCompte): array
    {
        require_once __DIR__ . '/../adaptateurs/EmetteurCarte.php';
        $compte = &$this->compteActif($numeroCompte);
        if ($compte['carte'] !== null) {
            throw new BanqueException('Ce compte a déjà une carte bancaire.');
        }
        $date = new DateTime('+2 years');
        do {
            $numeroCarte = EmetteurCarte::numero();
        } while (in_array($numeroCarte, $this->d['numerosCartes'] ?? [], true));
        $this->d['numerosCartes'][] = $numeroCarte;   // le CVV est fabriqué mais jamais conservé ni affiché
        $chiffres = str_replace('-', '', $numeroCarte);
        $compte['carte'] = [
            'numeroMasque' => substr($chiffres, 0, 3) . '* **** **** ' . substr($chiffres, -4),
            'expiration' => $date->format('m/Y'),
            'etat' => 'ACTIF',
        ];
        return $compte['carte'];
    }

    public function listerTransactions(?string $numeroCompte = null, int $limite = 100): array
    {
        $t = array_reverse($this->d['transactions']);
        if ($numeroCompte !== null) {
            $t = array_values(array_filter($t, fn($x) => $x['numeroCompte'] === $numeroCompte));
        }
        return array_slice($t, 0, $limite);
    }

    public function changerStatutClient(int $clientId, string $statut): void
    {
        if (!isset($this->d['clients'][$clientId])) {
            throw new BanqueException('Client introuvable.');
        }
        if (!in_array($statut, self::STATUTS_CLIENT, true)) {
            throw new BanqueException('Statut de client inconnu.');
        }
        $this->d['clients'][$clientId]['statut'] = $statut;
    }

    public function changerEtatCompte(string $numeroCompte, string $etat): void
    {
        if (!isset($this->d['comptes'][$numeroCompte])) {
            throw new BanqueException('Compte introuvable.');
        }
        if (!in_array($etat, self::ETATS_COMPTE, true)) {
            throw new BanqueException('État de compte inconnu.');
        }
        $compte = &$this->d['comptes'][$numeroCompte];
        if ($compte['etat'] === 'CLOTURER') {
            throw new BanqueException('Un compte clôturé ne peut plus être modifié.');
        }
        if ($etat === 'CLOTURER' && $compte['solde'] > 0) {
            throw new BanqueException('Retirez le solde avant de clôturer le compte.');
        }
        $compte['etat'] = $etat;
    }

    public function changerEtatCarte(string $numeroCompte, string $etat): void
    {
        if (!isset($this->d['comptes'][$numeroCompte])) {
            throw new BanqueException('Compte introuvable.');
        }
        if (!in_array($etat, self::ETATS_CARTE, true)) {
            throw new BanqueException('État de carte inconnu.');
        }
        $compte = &$this->d['comptes'][$numeroCompte];
        if ($compte['carte'] === null) {
            throw new BanqueException('Ce compte n\'a pas de carte.');
        }
        $compte['carte']['etat'] = $etat;
    }

    // ---- outils internes -------------------------------------------------

    private function verifierMontant(int $montant): void
    {
        if (!$this->montantValide($montant)) {
            throw new BanqueException('Le montant doit être compris entre 5 000 et 5 000 000 FCFA.');
        }
    }

    private function montantValide(int $montant): bool
    {
        return $montant >= self::MONTANT_MIN && $montant <= self::MONTANT_MAX;
    }

    private function &compteActif(string $numero): array
    {
        if (!isset($this->d['comptes'][$numero])) {
            throw new BanqueException('Compte introuvable.');
        }
        $compte = &$this->d['comptes'][$numero];
        if ($compte['etat'] !== 'ACTIF') {
            throw new BanqueException('Ce compte n\'est pas actif.');
        }
        return $compte;
    }

    private function journaliser(string $num, string $type, int $montant, string $motif): void
    {
        $this->d['transactions'][] = [
            'id' => count($this->d['transactions']) + 1, 'type' => $type, 'montant' => $montant,
            'motif' => $motif, 'date' => date('Y-m-d H:i'), 'numeroCompte' => $num,
        ];
    }

    private function donneesInitiales(): array
    {
        return [
            'seqClient' => 2, 'seqCompte' => 2, 'numerosCartes' => ['4530-1234-5678-5156'],
            'clients' => [1 => [
                'id' => 1, 'nom' => 'Awa Traoré', 'email' => 'awa@exemple.ml', 'telephone' => '70123456',
                'adresse' => 'Bamako, ACI 2000', 'dateNaissance' => '1995-04-12', 'statut' => 'ACTIF',
            ], 2 => [
                'id' => 2, 'nom' => 'Moussa Keïta', 'email' => 'moussa@exemple.ml', 'telephone' => '76543210',
                'adresse' => 'Bamako, Lafiabougou', 'dateNaissance' => '1988-09-03', 'statut' => 'ACTIF',
            ]],
            'comptes' => ['CMPT-2026-a1b2c1' => [
                'numero' => 'CMPT-2026-a1b2c1', 'clientId' => 1, 'type' => 'COURANT',
                'solde' => 250000, 'etat' => 'ACTIF', 'carte' => null,
            ], 'CMPT-2026-a1b2c2' => [
                'numero' => 'CMPT-2026-a1b2c2', 'clientId' => 2, 'type' => 'EPARGNE',
                'solde' => 480000, 'etat' => 'ACTIF',
                'carte' => ['numeroMasque' => '453* **** **** 5156', 'expiration' => '12/2028', 'etat' => 'ACTIF'],
            ]],
            'transactions' => [[
                'id' => 1, 'type' => 'DEPOT', 'montant' => 250000, 'motif' => 'Dépôt initial',
                'date' => date('Y-m-d H:i'), 'numeroCompte' => 'CMPT-2026-a1b2c1',
            ]],
        ];
    }
}
