<?php
    class Cvv{
        private string $numcvv;
        public function __construct(
            string $numccv
        )
        {
            $this->numcvv = $numccv;
        }

        public function estValide() : bool
        {
            $pattern = '/^[0-9]{3}$/';
            if(preg_match($pattern, $this->numcvv)) return true;
            return false;
        }
        public function getCvv() : string
        {
            return $this->numcvv;
        }
    }