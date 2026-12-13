<?php
/**
 * Connexion du conseiller. Pas d'inscription : les comptes sont dans acces.php.
 *  - le mot de passe n'est jamais stocké en clair (password_hash / password_verify) ;
 *  - après 5 échecs, la connexion est bloquée 60 secondes ;
 *  - l'identifiant de session change à la connexion (contre la fixation de session).
 */
final class Authentification
{
    private const ESSAIS_MAX = 5;
    private const BLOCAGE_SECONDS = 60;

    public static function connecte(): bool
    {
        return !empty($_SESSION['utilisateur']);
    }

    public static function utilisateur(): string
    {
        return (string)($_SESSION['utilisateur'] ?? '');
    }

    /** @throws BanqueException si le blocage est actif ou si les identifiants sont faux */
    public static function connecter(string $nom, string $motDePasse): void
    {
        $reste = (int)($_SESSION['connexion_bloquee_jusqua'] ?? 0) - time();
        if ($reste > 0) {
            throw new BanqueException("Trop de tentatives. Réessayez dans $reste secondes.");
        }

        $comptes = require __DIR__ . '/acces.php';
        $cle = strtolower(trim($nom));
        // Même travail de vérification que le nom existe ou non : on ne révèle pas quels noms sont valides.
        $empreinte = $comptes[$cle] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $valide = password_verify($motDePasse, $empreinte) && isset($comptes[$cle]);

        if (!$valide) {
            $_SESSION['connexion_echecs'] = (int)($_SESSION['connexion_echecs'] ?? 0) + 1;
            if ($_SESSION['connexion_echecs'] >= self::ESSAIS_MAX) {
                $_SESSION['connexion_echecs'] = 0;
                $_SESSION['connexion_bloquee_jusqua'] = time() + self::BLOCAGE_SECONDS;
                throw new BanqueException('Trop de tentatives. Réessayez dans ' . self::BLOCAGE_SECONDS . ' secondes.');
            }
            throw new BanqueException('Nom d’utilisateur ou mot de passe incorrect.');
        }

        session_regenerate_id(true);
        unset($_SESSION['connexion_echecs'], $_SESSION['connexion_bloquee_jusqua']);
        $_SESSION['utilisateur'] = $cle;
    }

    public static function deconnecter(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
