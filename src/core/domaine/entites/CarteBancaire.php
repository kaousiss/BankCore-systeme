<?php
    class CarteBancaire{
        private readonly int $idCarte;
        private readonly NumeroCarte $numCarte;
        private ?DateExpiration $dateExpiration;
        private Cvv $cvv;
        private readonly Compte $compte;
        private EtatCarte $etat;
        public function __construct(NumeroCarte $numCarte,
            Cvv $cvv,
            Compte $compte,
            ?DateExpiration $dateExpiration = null,
            EtatCarte $etat = new EtatCarte('ACTIVE')
            )
        {
            $dateParDefaut = new DateTime("now");
            $this->numCarte = $numCarte;
            $this->cvv = $cvv;
            $this->dateExpiration = $dateExpiration??$dateParDefaut->add(new DateInterval("PT2Y"));
            $this->compte = $compte;
            $this->etat = $etat;
        }
        public function getIdCarte() : int
        {
            return self::$idCarte;
        }
        public function getNumCarte() : NumeroCarte
        {
            return self::$numCarte;
        }
        public function getCvv() : Cvv
        {
            return self::$cvv;
        }
        public function getDateExpiration() : DateExpiration
        {
            return self::$dateExpiration;
        }
        public function getCompte() : Compte
        {
            return self::$compte;
        }
        public function getEtat() : EtatCarte
        {
            return self::$etat;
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
            self::$etat->setEtat($this->etat::ACTIF);
        }
        public function desactiver(){
            self::$etat->setEtat($this->etat::ACTIF);
        }
        public function expiree(){
            $this->etat->setEtat($this->etat::EXPIREE);
        }
        public function estExpiree(): bool
        {
            if ((new DateTime()) > $this->dateExpiration->getDate()) 
            {
                $this->expiree();
                return true;
            }
            return false;
        }
    }