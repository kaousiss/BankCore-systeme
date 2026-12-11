<?php
    class CarteBancaire{
        private readonly int $idCompte;
        private readonly NumeroCarte $numCarte;
        private DateExpiration $dateExpiration;
        private Cvv $cvv;
        private readonly Compte $compte;
    }