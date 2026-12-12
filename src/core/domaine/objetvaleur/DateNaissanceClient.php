<?php
    class DateNaissanceClient{
        private DateTime $dateNaissance;
        
        public function __construct(DateTime $dateNaissance)
        {
            $this->dateNaissance = $dateNaissance;
        }
        public function estMajeur() :bool{
            $diff = $this->dateNaissance->diff(new DateTime());
            return $diff->invert === 0 && $diff->y >= 18;
        }
        public function getDateNaissance() : DateTime
        {
            return $this->dateNaissance;
        }
        public function setDateNaissance(DateTime $dateNaissance){
            $this->dateNaissance = $dateNaissance;
        }
    }