<?php
    class TelClient{
        private string $telephone;

        public function verifierTelephone(){
            if(!preg_match("/^\d{8,10}$/", $this->telephone)) return false;
            return true;
        }
        
    }