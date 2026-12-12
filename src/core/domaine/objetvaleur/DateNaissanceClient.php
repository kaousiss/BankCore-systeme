<?php
    class DateNaissanceClient{
        private DateTime $dateNaissance;
        
        public function __construct(DateTime $dateNaissance)
        {
            $this->dateNaissance = $dateNaissance;
        }
        public function estMajeur() :bool{
            if((new DateTime())->diff($this->dateNaissance)->y >= 18) return true;
            return false;
        }
        public function getDateNaissance() : DateTime
        {
            return $this->dateNaissance;
        }
        public function setDateNaissance(DateTime $dateNaissance){
            $this->dateNaissance = $dateNaissance;
        }
    }