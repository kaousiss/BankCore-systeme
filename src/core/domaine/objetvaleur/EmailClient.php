<?php
    final class EmailClient
    {
        private string $email;
        public function __construct(string $email)
        {
            $this->email = $email;
        }

        public function VerifierEmail(): bool{
            if(filter_var($this->email, FILTER_VALIDATE_EMAIL)) return true;
            return false;
        }
    }
    