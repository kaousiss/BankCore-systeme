<?php
    final class EmailClient
    {
        private string $email;
        public function __construct(string $email)
        {
            $this->email = $email;
        }

        public function verifierEmail(): bool{
            if(filter_var($this->email, FILTER_VALIDATE_EMAIL)) return true;
            return false;
        }
        public function getEmail() : string
        {
            return $this->email;
        }
        public function setEmail(string $email){
            $this->email = $email;
        }
    }
    