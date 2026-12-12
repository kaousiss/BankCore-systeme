<?php
    class TypeCompte{
        public const COURANT = 'COURANT';
        public const EPARGNE = 'EPARGNE';
        public const INVESTISSEMENT = 'INVESTISSEMENT';
        private string $type;
        public function __construct(string $type)
        {
            $this->type = strtoupper(trim($type));
        }
        public function estValide():bool
        {
            if(strcmp($this->type, self::COURANT) == 0|| strcmp($this->type, self::EPARGNE) == 0 ||
                strcmp($this->type, self::INVESTISSEMENT) == 0)
                return true;
            return false;
        }
        public function getType() : string
        {
            return $this->type;
        }
        public function setType(string $type){
            $this->type = strtoupper(trim($type));
        }
    }