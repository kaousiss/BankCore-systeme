<?php
    class EtatCarte{
        public const ACTIF = 'ACTIVE';
        public const INACTIF = 'INACTIVE';
        public const EXPIREE = 'EXPIREE';
        private string $etat;
        public function __construct(string $etat)
        {
            $this->etat = strtoupper(trim($etat));
        }

        public function estValide(): bool
        {
            if(strcmp($this->etat,self::ACTIF)== 0 || strcmp($this->etat,self::INACTIF)== 0 
                || strcmp($this->etat,self::EXPIREE)== 0)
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