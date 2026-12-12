<?php
    class EtatCompte{
        public const ACTIF = 'ACTIF';
        public const GELER = 'GELER';
        public const CLOTURER = 'CLOTURER';
        private string $etat;
        public function __construct(string $etat)
        {
            $this->etat = strtoupper(trim($etat));
        }

        public function estValide(): bool
        {
            if(strcmp($this->etat,self::ACTIF)== 0 || strcmp($this->etat,self::GELER)== 0 
                || strcmp($this->etat,self::CLOTURER)== 0)
                return true;
            return false;
        }
        public function getEtat(): string
        {
            return $this->etat;
        }
        public function setEtat(string $etat){
            $this->etat = strtoupper(trim($etat));
        }
    }