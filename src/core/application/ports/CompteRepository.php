<?php
    interface CompteRepository{
        public function compte(int $idCompte) : Compte;
        public function creerCompte(Compte $compte):void;
    }