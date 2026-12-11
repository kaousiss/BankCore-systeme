<?php

    //include '../ValeurObjet';
    class Client
    {
        private int $id;
        private string $nom;
        private EmailClient $email;
        private TelClient $telephone;
        private string $adresse;
        private ?StatutClient $statut;

        public function __construct(
            String $nom, 
            EmailClient $email, 
            TelClient $telephone, 
            string $adresse, 
            ?StatutClient $statut = new StatutClient('ACTIF')
            )
        {
            $this->nom = $nom;
            $this->email = $email;
            $this->telephone = $telephone;
            $this->adresse = $adresse;
            $this->statut = $statut;
        }

        public function estActif(): bool{
            if(strcmp($this->statut->getStatut(),$this->statut::ACTIF)== 0) return true;
            return false;
        }

        public function suspendreClient(){
            $this->statut->setStatut($this->statut::SUSPENDU);
        }

        public function activerClient(){
            $this->statut->setStatut($this->statut::ACTIF);
        }
    }
    