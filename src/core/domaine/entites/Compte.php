<?php
    class Compte{
        private readonly ?int $idCompte;
        private readonly ?NumeroCompte $numCompte;
        private SoldeCompte $solde;
        private readonly TypeCompte $type;
        private ?EtatCompte $etat;
        private readonly Client $client;
        public function __construct(
        TypeCompte $type,
        Client $client,
        ?NumeroCompte $numCompte = null,
        ?EtatCompte $etat = new EtatCompte('ACTIF'),
        ?int $idCompte = null
        ) 
        {  
            $annee = date('Y');
            $this->idCompte = $idCompte;
            $this->numCompte = $numCompte??(new NumeroCompte("CMPT-".$annee."-".bin2hex(random_bytes(4))));
            $this->solde = new SoldeCompte(0);
            $this->type = $type;
            $this->etat = $etat;
            $this->client = $client;
        }
        public function getIdCompte(): ?int {
            return $this->idCompte;
        }
        public function getNumCompte(): ?NumeroCompte {
            return $this->numCompte;
        }
        public function getSolde(): SoldeCompte {
            return $this->solde;
        }
        public function getType(): TypeCompte {
            return $this->type;
        }
        public function getEtat(): ?EtatCompte {
            return $this->etat;
        }
        public function getClient(): Client {
            return $this->client;
        }
        public function deposer(int $montant)
        {
            if ($this->etat !== null && !$this->estActif()) {
                throw new DomaineException("Impossible de déposer sur un compte inactif.");
            }
            if ($montant <= 0) {
                throw new DomaineException("Le montant du dépôt doit être positif.");
            }
            $this->solde->ajouter($montant);
        }
        public function retirer(int $montant){
            if ($this->etat !== null && !$this->estActif()) {
                throw new DomaineException("Impossible de retirer d'un compte inactif.");
            }
            if ($montant <= 0) {
                throw new DomaineException("Le montant du retrait doit être positif.");
            }
            if ($montant > $this->solde->getSolde()) {
                throw new DomaineException("Solde insuffisant.");
            }
            $this->solde->retirer($montant);
        }
        public function geler(){
            $this->etat->setEtat(EtatCompte::GELER);
        }
        public function degeler(){
            $this->etat->setEtat(EtatCompte::ACTIF);
        }
        public function cloturer(){
            $this->etat->setEtat(EtatCompte::CLOTURER);
        }
        public function estActif(): bool{
            if ($this->etat === null) {
                return false;
            }
            return strcmp($this->etat->getEtat(), EtatCompte::ACTIF) === 0;
        }

        public function __toString(): string
        {
            $id = $this->idCompte ?? 'Non défini';
            $num = $this->numCompte ? $this->numCompte->getNumero() : 'Non défini';
            $etat = $this->etat ? $this->etat->getEtat() : 'Non défini';
            return sprintf(
                "Compte [ID: %s, Numéro: %s, Type: %s, Solde: %d, État: %s, Client: %s]",
                $id,
                $num,
                $this->type->getType(),
                $this->solde->getSolde(),
                $etat,
                $this->client->getNom()
            );
        }
    }