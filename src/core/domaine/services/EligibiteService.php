<?php
    class EligibiteService{
        public function peutAvoirCompte(
            Client $client,){
                if(!$client->estActif())
                    throw new DomaineException("Le client : ".$client->getNom().
                " N°".$client->getId()." est inactif.");
                if(!$client->peutAvoirCompte())
                    throw new DomaineException("Le client : ".$client->getNom().
                " N°".$client->getId()." a atteint sa limite de création de compte");
            }
    }