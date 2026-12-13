<?php
/** Petits outils d'affichage : échappement, formats, messages flash, CSRF. */
final class Vue
{
    public static function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function fcfa(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}") . "\u{00A0}FCFA";
    }

    private const ICONES = [
        'tableau' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'clients' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'comptes' => '<path d="M3 10 12 4l9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path d="M3 21h18"/>',
        'operations' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
        'transactions' => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'recherche' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'carte' => '<rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20M6 15h4"/>',
        'succes' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'erreur' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.2h.01"/>',
        'depot' => '<path d="M17 7 7 17"/><path d="M17 17H7V7"/>',
        'retrait' => '<path d="M7 17 17 7"/><path d="M7 7h10v10"/>',
        'utilisateur' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'retour' => '<path d="m15 18-6-6 6-6"/>',
        'oeil' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'oeil-barre' => '<path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a10 10 0 0 0 4.4-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'sortie' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'cadenas' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'sans_contact' => '<path d="M8 6a8 8 0 0 1 0 12M12 8.5a4.5 4.5 0 0 1 0 7M16 10.5a1.5 1.5 0 0 1 0 3"/>',
    ];

    public static function icone(string $nom, int $taille = 18): string
    {
        return '<svg class="ico" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (self::ICONES[$nom] ?? '') . '</svg>';
    }

    public static function typeCompte(string $type): string
    {
        return ['COURANT' => 'Courant', 'EPARGNE' => 'Épargne', 'INVESTISSEMENT' => 'Investissement'][$type] ?? ucfirst(strtolower($type));
    }

    public static function initiales(string $nom): string
    {
        $mots = preg_split('/\s+/', trim($nom));
        $i = mb_strtoupper(mb_substr($mots[0] ?? '', 0, 1));
        if (count($mots) > 1) {
            $i .= mb_strtoupper(mb_substr(end($mots), 0, 1));
        }
        return $i;
    }

    /** Classe de couleur d'avatar stable pour un même nom. */
    public static function teinte(string $nom): string
    {
        return 'av' . (crc32($nom) % 6);
    }

    public static function dateFr(string $iso): string
    {
        $d = DateTime::createFromFormat('Y-m-d', substr($iso, 0, 10));
        return $d ? $d->format('d/m/Y') : $iso;
    }

    public static function age(string $iso): int
    {
        $d = DateTime::createFromFormat('Y-m-d', substr($iso, 0, 10));
        return $d ? $d->diff(new DateTime())->y : 0;
    }

    public static function dateLongue(): string
    {
        $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $n = new DateTime();
        return $jours[(int)$n->format('w')] . ' ' . $n->format('j') . ' ' . $mois[(int)$n->format('n')] . ' ' . $n->format('Y');
    }

    /** Pastille d'état : ton = ok | bad | warn | neutre. */
    public static function pastille(string $texte, string $ton): string
    {
        return '<span class="pastille ' . $ton . '">' . self::e($texte) . '</span>';
    }

    public static function pastilleCarte(string $etat): string
    {
        return self::pastille(['ACTIF' => 'Active', 'INACTIF' => 'Bloquée', 'EXPIREE' => 'Expirée'][$etat] ?? $etat,
            ['ACTIF' => 'ok', 'INACTIF' => 'bad', 'EXPIREE' => 'warn'][$etat] ?? 'neutre');
    }

    /** Options d'une liste déroulante de filtre ; la valeur '' veut dire « tous ». */
    public static function options(array $choix, string $courant): string
    {
        $html = '';
        foreach ($choix as $valeur => $libelle) {
            $html .= '<option value="' . self::e($valeur) . '"' . ((string)$valeur === $courant ? ' selected' : '') . '>' . self::e($libelle) . '</option>';
        }
        return $html;
    }

    public static function pastilleCompte(string $etat): string
    {
        return self::pastille(self::etatCompte($etat), ['ACTIF' => 'ok', 'GELER' => 'warn'][$etat] ?? 'neutre');
    }

    public static function fcfaMontant(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}");
    }

    /** Libellé lisible d'un état de compte (GELER → Gelé, CLOTURER → Clôturé). */
    public static function etatCompte(string $etat): string
    {
        return ['ACTIF' => 'Actif', 'GELER' => 'Gelé', 'CLOTURER' => 'Clôturé'][$etat] ?? ucfirst(strtolower($etat));
    }

    /** Nom du script courant (index.php), pour que les liens restent valides même si le fichier est renommé. */
    public static function script(): string
    {
        return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    }

    public static function url(string $page, array $params = []): string
    {
        return self::script() . '?' . http_build_query(['page' => $page] + $params);
    }

    /** Faux quand l'Application ne sait pas enregistrer un motif : le champ « motif » est alors masqué. */
    public static bool $saisieMotif = true;
    /** Bandeau permanent (ex. mode démonstration). */
    public static ?string $bandeau = null;

    public static function flash(string $type, string $message, ?string $detail = null): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message, 'detail' => $detail];
    }

    public static function lireFlash(): array
    {
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $f;
    }

    public static function memoriserSaisie(array $post): void
    {
        unset($post['csrf'], $post['cvv']);   // le CVV ne doit jamais être conservé, même en session
        $_SESSION['ancienne_saisie'] = $post;
    }

    /** Valeur saisie avant une erreur, pour ne pas obliger à tout retaper. */
    public static function ancien(string $champ, string $defaut = ''): string
    {
        return self::e($_SESSION['ancienne_saisie'][$champ] ?? $defaut);
    }

    public static function oublierSaisie(): void
    {
        unset($_SESSION['ancienne_saisie']);
    }

    public static function jeton(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }

    public static function champCsrf(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::jeton() . '">';
    }

    public static function jetonValide(): bool
    {
        return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '');
    }

    /** Page sans menu (connexion). */
    public static function rendreSeul(string $vue, array $donnees = [], string $titre = ''): void
    {
        extract($donnees, EXTR_SKIP);
        $flashs = self::lireFlash();
        ob_start();
        require __DIR__ . "/vues/$vue.php";
        $contenu = ob_get_clean();
        require __DIR__ . '/vues/layout_simple.php';
        self::oublierSaisie();
    }

    public static function rendre(string $vue, array $donnees = [], string $titre = ''): void
    {
        extract($donnees, EXTR_SKIP);
        $flashs = self::lireFlash();
        ob_start();
        require __DIR__ . "/vues/$vue.php";
        $contenu = ob_get_clean();
        require __DIR__ . '/vues/layout.php';
        self::oublierSaisie();
    }
}
