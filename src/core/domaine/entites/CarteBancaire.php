<?php
    class CarteBancaire{
        private readonly ?int $idCarte;
        private readonly NumeroCarte $numCarte;
        private ?DateExpiration $dateExpiration;
        private Cvv $cvv;
        private readonly Compte $compte;
        private EtatCarte $etat;
        public function __construct(
            NumeroCarte $numCarte,
            Cvv $cvv,
            Compte $compte,
            ?DateExpiration $dateExpiration = null,
            EtatCarte $etat = new EtatCarte('ACTIVE'),
            ?int $idCarte = null
            )
        {
            $dateParDefaut = new DateTime("now");
            $this->idCarte = $idCarte;
            $this->numCarte = $numCarte;
            $this->cvv = $cvv;
            $this->dateExpiration = $dateExpiration??(new DateExpiration($dateParDefaut->modify('+2 years')));
            $this->compte = $compte;
            $this->etat = $etat;
        }
        public function getIdCarte() : ?int
        {
            return $this->idCarte;
        }
        public function getNumCarte() : NumeroCarte
        {
            return $this->numCarte;
        }
        public function getCvv() : Cvv
        {
            return $this->cvv;
        }
        public function getDateExpiration() : ?DateExpiration
        {
            return $this->dateExpiration;
        }
        public function getCompte() : Compte
        {
            return $this->compte;
        }
        public function getEtat() : EtatCarte
        {
            return $this->etat;
        }
        public function setCvv(Cvv $cvv)
        {
            $this->cvv = $cvv;
        }
        public function setDateExpiration( DateExpiration $dateExpiration)
        {
            $this->dateExpiration = $dateExpiration;
        }
        public function setEtat(EtatCarte $etat)
        {
            $this->etat = $etat;
        }
        public function estActif(): bool{
            if(strcmp($this->etat->getEtat(),$this->etat::ACTIF)== 0) return true;
            return false;
        }
        public function activer(){
            $this->etat->setEtat($this->etat::ACTIF);
        }
        public function desactiver(){
            $this->etat->setEtat($this->etat::INACTIF);
        }
        public function expiree(){
            $this->etat->setEtat($this->etat::EXPIREE);
        }
        public function estExpiree(): bool
        {
            if ($this->dateExpiration !== null && (new DateTime()) > $this->dateExpiration->getDate()) 
            {
                $this->expiree();
                return true;
            }
            return false;
        }

        public function __toString(): string
        {
            $id = $this->idCarte ?? 'Non défini';
            $dateExp = $this->dateExpiration ? $this->dateExpiration->getDate()->format('Y-m-d') : 'Non définie';
            $numCompte = $this->compte->getNumCompte() ? $this->compte->getNumCompte()->getNumero() : 'Non défini';
            return sprintf(
                "CarteBancaire [ID: %s, Numéro: %s, Expiration: %s, CVV: %s, État: %s, Compte: %s]",
                $id,
                $this->numCarte->getNumero(),
                $dateExp,
                $this->cvv->getCvv(),
                $this->etat->getEtat(),
                $numCompte
            );
        }
    }