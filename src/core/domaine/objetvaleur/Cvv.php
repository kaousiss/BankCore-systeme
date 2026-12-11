<?php
    class Cvv{
        private int $numcvv;
        public function __construct(
            int $numccv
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
    }