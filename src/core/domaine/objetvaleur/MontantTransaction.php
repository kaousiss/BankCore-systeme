<?php
    class MontantTransaction{
        private int $montant;

        public function __construct(int $montant)
        {
            $this->montant = $montant;
        }

        public function verifieMontant(): bool{
            if($this->montant >= 5_000 && $this->montant <= 5_000_000) return true;
            return false;
        }
        public function getMontant() : int
        {
            return $this->montant;
        }
        public function setMontant(int $montant){
            $this->montant = $montant;
        }
    }