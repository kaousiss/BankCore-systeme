<?php

    class StatutClient{
        public const ACTIF = 'ACTIF';
        public const SUSPENDU = 'SUSPENDU';
        private string $statut;
        public function __construct(string $statut)
        {
            $this->statut = strtoupper(trim($statut));
        }

        public function VerifieStatut():bool{
            if(strcmp($this->statut, self::ACTIF)==0 || strcmp($this->statut, self::SUSPENDU) == 0) return true;
            return false;
        }

        public function getStatut() : String
        {
            return $this->statut;
        }

        public function setStatut(string $statut){
            $this->statut = trim($statut);
        }
    }