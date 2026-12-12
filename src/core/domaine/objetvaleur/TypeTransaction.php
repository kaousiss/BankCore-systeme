<?php
    class TypeTransaction{
        public const DEPOT = 'DEPOT';
        public const RETRAIT = 'RETRAIT';
        public string $type;
        public function __construct(string $type)
        {
            $this->type = $type;
        }

        public function estValide(): bool
        {
            if(strcmp($this->type, self::RETRAIT)==0 || strcmp($this->type, self::DEPOT)==0) 
                return true;
            return false;
        }
        public function getType() : string
        {
            return $this->type;
        }
        public function setType(string $type){
            $this->type = $type;
        }
    }