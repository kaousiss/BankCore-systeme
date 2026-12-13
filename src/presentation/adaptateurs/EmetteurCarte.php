<?php
/**
 * Fabrique le numéro et le CVV d'une nouvelle carte, comme le fait l'émetteur (la banque) :
 * le conseiller ne les choisit pas et ne les voit jamais.
 *
 *  - Numéro : 16 chiffres = préfixe de la banque (4 chiffres) + 11 chiffres tirés au hasard
 *    + 1 chiffre de contrôle (algorithme de Luhn, celui des vraies cartes). Écrit XXXX-XXXX-XXXX-XXXX.
 *  - CVV : 3 chiffres tirés au hasard (random_int, source cryptographique de PHP).
 *
 * À terme, cette fabrication devrait vivre dans le domaine (service d'émission de carte) ;
 * en attendant, elle est ici, isolée dans une seule classe facile à déplacer.
 */
final class EmetteurCarte
{
    private const PREFIXE_BANQUE = '4532';

    public static function numero(): string
    {
        $corps = self::PREFIXE_BANQUE;
        for ($i = 0; $i < 11; $i++) {
            $corps .= random_int(0, 9);
        }
        return implode('-', str_split($corps . self::cleLuhn($corps), 4));
    }

    public static function cvv(): string
    {
        return str_pad((string)random_int(0, 999), 3, '0', STR_PAD_LEFT);
    }

    /** Vrai si les chiffres (tirets ignorés) respectent la clé de contrôle de Luhn. */
    public static function luhnValide(string $numero): bool
    {
        $chiffres = preg_replace('/\D/', '', $numero);
        return strlen($chiffres) > 1 && self::cleLuhn(substr($chiffres, 0, -1)) === (int)substr($chiffres, -1);
    }

    private static function cleLuhn(string $corps): int
    {
        $somme = 0;
        foreach (array_reverse(str_split($corps)) as $rang => $c) {
            $d = (int)$c;
            if ($rang % 2 === 0) {          // un chiffre sur deux, en partant de la droite du corps, est doublé
                $d *= 2;
                if ($d > 9) { $d -= 9; }
            }
            $somme += $d;
        }
        return (10 - $somme % 10) % 10;
    }
}
