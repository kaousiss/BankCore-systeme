<?php
    class TelClient{
        private string $telephone;
        
        public function __construct(string $telephone)
        {
            $this->telephone = $telephone;
        }
        public function verifierTelephone(): bool{
            if(!preg_match("/^\d{8,10}$/", $this->telephone)) return false;
            return true;
        }
        public function getTelephone() : string
        {
            return $this->telephone;
        }
        public function setTelephone(string $telephone)
        {
            $this->telephone = $telephone;
        }
    }