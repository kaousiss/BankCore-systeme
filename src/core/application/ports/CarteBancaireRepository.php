<?php
    interface CarteBancaireRepository{
        public function carteBancaire(int $idCarte) : CarteBancaire;
        public function creerCarte(CarteBancaire $carteBancaire);

    }