<?php
/**
 * Adaptateur : branche la présentation sur la VRAIE pile (domaine + infrastructure).
 *  - LECTURES  → LecturesBancaires (infrastructure), traduites en tableaux simples pour les écrans.
 *  - ÉCRITURES → objet « cas d'usage » (BanqueUseCase, ou la proposition provisoire).
 * Les écrans ne voient jamais d'entités du domaine ni de lignes SQL : ils reçoivent les formats
 * documentés dans BanqueServiceInterface. Le numéro de carte est masqué ICI, le CVV n'est jamais lu.
 */

require_once __DIR__ . '/../contrats/BanqueServiceInterface.php';
require_once __DIR__ . '/../../core/domaine/exception/DomaineException.php';

final class BanqueServiceReel implements BanqueServiceInterface
{
    /** @param object $app objet exposant ->lectures (LecturesBancaires) ; @param object $cas cas d'usage d'écriture */
    public function __construct(private object $app, private object $cas) {}

    // ───────────── lectures ─────────────

    public function listerClients(?string $recherche = null): array
    {
        $comptesOuverts = [];
        foreach ($this->app->lectures->listerComptes() as $c) {
            if (self::etatCompte($c['etat']) !== 'CLOTURER') {
                $comptesOuverts[(int)$c['id_client']] = ($comptesOuverts[(int)$c['id_client']] ?? 0) + 1;
            }
        }
        return array_map(fn(array $r) => [
            'id' => (int)$r['id_client'],
            'nom' => $r['nom'],
            'email' => $r['email'],
            'telephone' => $r['telephone'],
            'adresse' => $r['adresse'],
            'dateNaissance' => substr((string)$r['date_naissance'], 0, 10),
            'statut' => strtoupper($r['statut']),
            'nbComptes' => $comptesOuverts[(int)$r['id_client']] ?? 0,
        ], $this->app->lectures->listerClients($recherche));
    }

    public function listerComptes(?int $clientId = null): array
    {
        $expirations = [];
        foreach ($this->app->lectures->listerCartes() as $carte) {
            $expirations[$carte['numero_compte']] = (string)$carte['date_expiration'];
        }
        $lignes = $this->app->lectures->listerComptes($clientId);
        usort($lignes, fn($a, $b) => (int)$b['id_compte'] <=> (int)$a['id_compte']);   // le plus récent d'abord

        return array_map(function (array $r) use ($expirations): array {
            $carte = null;
            if (!empty($r['numero_carte'])) {
                $exp = $expirations[$r['numero_compte']] ?? null;
                $carte = [
                    'numeroMasque' => self::masquer($r['numero_carte']),
                    'expiration' => $exp ? date('m/Y', strtotime($exp)) : '',
                    'etat' => self::etatCarte((string)$r['etat_carte'], $exp),
                ];
            }
            return [
                'numero' => $r['numero_compte'],
                'clientId' => (int)$r['id_client'],
                'clientNom' => $r['nom_client'],
                'type' => strtoupper($r['type_compte']),
                'solde' => (int)$r['solde'],
                'etat' => self::etatCompte($r['etat']),
                'carte' => $carte,
            ];
        }, $lignes);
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

    public function listerTransactions(?string $numeroCompte = null, int $limite = 100): array
    {
        $idCompte = null;
        if ($numeroCompte !== null) {
            foreach ($this->app->lectures->listerComptes() as $c) {
                if ($c['numero_compte'] === $numeroCompte) {
                    $idCompte = (int)$c['id_compte'];
                }
            }
            if ($idCompte === null) {
                return [];
            }
        }
        $lignes = $this->app->lectures->historiqueTransactions($idCompte, null, $limite);
        usort($lignes, fn($a, $b) => (int)$b['id_transaction'] <=> (int)$a['id_transaction']);   // départage les égalités de seconde

        return array_map(fn(array $t) => [
            'id' => (int)$t['id_transaction'],
            'type' => strtoupper($t['type_transaction']),
            'montant' => (int)$t['montant'],
            'motif' => (string)($t['motif'] ?? ''),
            'date' => substr((string)$t['date_transaction'], 0, 16),
            'numeroCompte' => $t['numero_compte'],
        ], $lignes);
    }

    // ───────────── écritures (déléguées au cas d'usage) ─────────────

    public function creerClient(array $donnees): int
    {
        return $this->proteger(fn() => $this->cas->creerClient($donnees));
    }

    public function changerStatutClient(int $clientId, string $statut): void
    {
        $this->proteger(fn() => $this->cas->changerStatutClient($clientId, $statut));
    }

    public function creerCompte(int $clientId, string $type): string
    {
        return $this->proteger(fn() => $this->cas->creerCompte($clientId, $type));
    }

    public function changerEtatCompte(string $numeroCompte, string $etat): void
    {
        $this->proteger(fn() => $this->cas->changerEtatCompte($numeroCompte, $etat));
    }

    public function deposer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->proteger(fn() => $this->cas->deposer($numeroCompte, $montant, $motif));
    }

    public function retirer(string $numeroCompte, int $montant, string $motif = ''): void
    {
        $this->proteger(fn() => $this->cas->retirer($numeroCompte, $montant, $motif));
    }

    public function associerCarte(string $numeroCompte): array
    {
        $this->proteger(fn() => $this->cas->associerCarte($numeroCompte));
        return $this->consulterCompte($numeroCompte)['carte'];
    }

    public function changerEtatCarte(string $numeroCompte, string $etat): void
    {
        $this->proteger(fn() => $this->cas->changerEtatCarte($numeroCompte, $etat));
    }

    // ───────────── traduction des erreurs et des vocabulaires ─────────────

    /** Les exceptions du domaine et de la base deviennent des BanqueException lisibles. */
    private function proteger(callable $action): mixed
    {
        try {
            return $action();
        } catch (BanqueException $e) {
            throw $e;
        } catch (DomaineException $e) {
            throw self::erreur($e->getMessage(), $e);
        } catch (PDOException $e) {
            $m = $e->getMessage();
            $lisible = match (true) {
                stripos($m, 'Duplicate') !== false && stripos($m, 'email') !== false,
                stripos($m, 'UNIQUE') !== false && stripos($m, 'email') !== false => 'Un client avec cet email existe déjà.',
                stripos($m, 'Duplicate') !== false && stripos($m, 'telephone') !== false,
                stripos($m, 'UNIQUE') !== false && stripos($m, 'telephone') !== false => 'Un client avec ce numéro de téléphone existe déjà.',
                (stripos($m, 'Duplicate') !== false || stripos($m, 'UNIQUE') !== false) && stripos($m, 'numero_carte') !== false
                    => 'Ce numéro de carte existe déjà.',
                // Valeur d'ENUM ou longueur de colonne refusée : le schéma n'est pas aligné sur le domaine.
                stripos($m, 'truncated') !== false, stripos($m, 'Data too long') !== false, stripos($m, 'enum') !== false,
                stripos($m, "'etat'") !== false, stripos($m, 'etat IN') !== false, stripos($m, 'numero_carte') !== false
                    => 'La base de données n\'accepte pas cette valeur : son schéma n\'est pas aligné sur le domaine (voir NOTES_POUR_LEQUIPE.md).',
                stripos($m, 'check') !== false => 'La base de données refuse cette valeur (montant ou compteur hors limites).',
                default => 'L\'enregistrement a échoué côté base de données.',
            };
            throw self::erreur($lisible, $e);
        } catch (Exception $e) {
            // Règle refusée par la couche Application (BanqueUseCase lance des Exception ordinaires) :
            // le message est déjà lisible, on le montre tel quel au lieu d'une « erreur technique ».
            throw self::erreur($e->getMessage(), $e);
        }
    }

    private static function erreur(string $message, Throwable $source): BanqueException
    {
        $e = new BanqueException($message, 0, $source);
        // Une règle métier se suffit à elle-même ; le détail technique ne sert que pour les pannes (SQL, etc.).
        $e->detail = ($source instanceof DomaineException || get_class($source) === Exception::class) ? null : get_class($source) . ' : ' . $source->getMessage();
        return $e;
    }

    /** La base écrit GELE/CLOTURE, le domaine GELER/CLOTURER : l'interface tolère les deux. */
    private static function etatCompte(string $etat): string
    {
        return match (strtoupper($etat)) { 'GELE', 'GELER' => 'GELER', 'CLOTURE', 'CLOTURER' => 'CLOTURER', default => 'ACTIF' };
    }

    private static function etatCarte(string $etat, ?string $expiration): string
    {
        if (strtoupper($etat) === 'EXPIREE' || ($expiration !== null && $expiration !== '' && strtotime($expiration) < time())) {
            return 'EXPIREE';
        }
        return strtoupper($etat) === 'ACTIVE' ? 'ACTIF' : 'INACTIF';
    }

    /** 3 premiers chiffres et 4 derniers visibles ; le reste (et le CVV, jamais lu) reste caché. */
    private static function masquer(string $numeroCarte): string
    {
        $chiffres = preg_replace('/\D/', '', $numeroCarte);
        return substr($chiffres, 0, 3) . '* **** **** ' . substr($chiffres, -4);
    }
}
