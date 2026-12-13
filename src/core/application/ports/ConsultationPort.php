<?php
/***
 * Un PORT = une interface.
 * L'application dit CE DONT ELLE A BESOIN, sans savoir comment c'est fait.
 * C'est l'infrastructure (la base de données) qui fournira l'implémentation.
 *
 * Celui-ci contient 5 recherches :
 *  - retrouver un client par son email ;
 *  - retrouver un compte par son numéro ;
 *  - retrouver une carte par son numéro ;
 *  - retrouver la carte d'un compte ;
 *  - lister les opérations d'un compte.
 */
interface ConsultationPort
{
    public function clientParEmail(EmailClient $email): ?Client;

    public function compteParNumero(NumeroCompte $numero): ?Compte;

    public function carteParNumero(NumeroCarte $numero): ?CarteBancaire;

    public function carteDuCompte(int $idCompte): ?CarteBancaire;

    /*** @return Transaction[] */
    public function transactionsDuCompte(int $idCompte): array;
}
