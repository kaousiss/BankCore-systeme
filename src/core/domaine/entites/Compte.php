<?php
    class Compte{
        private readonly int $idCompte;
        private readonly ?NumeroCompte $numCompte;
        private SoldeCompte $Solde;
        private readonly TypeCompte $type;
        private ?EtatCompte $etat;
        private readonly Client $client;
        public function __construct(
        TypeCompte $type,
        Client $client,
        ?NumeroCompte $numCompte = null,
        ?EtatCompte $etat = new EtatCompte('ACTIF')
        ) 
        {  
            $annee = date('Y');
            $this->numCompte = $numCompte??("CMPT-".$annee."-".bin2hex(random_bytes(4)));
            $this->Solde = new SoldeCompte(0);
            $this->type = $type;
            $this->etat = $etat;
            $this->client = $client;
        }
        public function getIdCompte(): int {
            return $this->idCompte;
        }
        public function getNumCompte(): NumeroCompte {
            return $this->numCompte;
        }
        public function getSolde(): SoldeCompte {
            return $this->Solde;
        }
        public function getType(): TypeCompte {
            return $this->type;
        }
        public function getEtat(): EtatCompte {
            return $this->etat;
        }
        public function getClient(): Client {
            return $this->client;
        }
        public function deposer(int $montant)
        {
            $this->Solde->ajouter($montant);
        }
        public function retirer(int $montant){
            $this->Solde->retirer($montant);
        }
        public function geler(){
            $this->etat->setEtat($this->etat::GELER);
        }
        public function degeler(){
            $this->etat->setEtat($this->etat::ACTIF);
        }
        public function cloturer(){
            $this->etat->setEtat($this->etat::CLOTURER);
        }
        public function estActif(): bool{
            if(strcmp($this->etat->getEtat(),$this->etat::ACTIF)== 0) return true;
            return false;
        }
    }