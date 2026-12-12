<?php
    class NombreCompte{
        private int $nbCompte;
        public function __construct(int $nbCompte)
        {
            $this->nbCompte = $nbCompte;
        }
        public function estValide() : bool
        {
            if($this->nbCompte >= 0 && $this->nbCompte <= 5) return true;
            return false;
        }
        public function getNbCompte() : int
        {
            return $this->nbCompte;
        }
        public function setNbCompte(int $nbCompte)
        {
            $this->nbCompte = $nbCompte;
        }
    }