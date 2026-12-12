<?php
    class NumeroCarte{
        private string $numero;
        public function __construct(string $numero)
        {
            $this->numero = $numero;
        }

        public function estValide():bool
        {
            $pattern = '/^([0-9]{4}-){3}[0-9]{4}$/';
            if(preg_match($pattern, $this->numero)) return true;
            return false;
        }
        public function getNumero() : string
        {
            return $this->numero;
        }
    }