<?php
    class SoldeCompte{
        private int $solde;
        public function __construct(int $solde)
        {
            $this->solde = $solde; 
        }
        public function getSolde(): int
        {
            return $this->solde;
        }
        public function setSolde(int $solde)
        {
            $this->solde += $solde;
        }
        public function estValide(): bool
        {
            if($this->solde>= 0) return true;
            return false;
        }

        public function ajouter(int $montant){
            $this->solde += $montant;
        }
        public function retirer(int $montant){
            $this->solde -= $montant;
        }
    }