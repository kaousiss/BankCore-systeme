<?php
    interface ClientRepository{
        public function client(int $id) : Client;
        public function enreigistrerClient(Client $client);
    }