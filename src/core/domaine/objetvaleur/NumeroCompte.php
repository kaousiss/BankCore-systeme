<?php
    final class NumeroCompte
    {
        private string $numero;
        public function __construct(string $numero)
        {
            $this->numero = $numero;
        }

        public function estValide():bool
        {
            $pattern = '/^CMPT-[0-9]{4}-[0-9a-fA-F]+$/';
            if(preg_match($pattern, $this->numero)) return true;
            return false;
        }
        public function getNumero() : string
        {
            return $this->numero;
        }
    }
    