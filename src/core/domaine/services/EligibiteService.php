<?php
    class EligibiteService{
        public function peutAvoirCompte(
            Client $client): void{
                $idAffichage = $client->getId() ?? 'non attribué';
                if(!$client->estActif())
                    throw new DomaineException("Le client : ".$client->getNom().
                " N°".$idAffichage." est inactif.");
                if(!$client->peutAvoirCompte())
                    throw new DomaineException("Le client : ".$client->getNom().
                " N°".$idAffichage." a atteint sa limite de création de compte");
        }
    }