<?php 
    class Transaction{
        private readonly int $idTransaction;
        private readonly TypeTransaction $type;
        private string $motif;
        private readonly MontantTransaction $montant;
        private readonly Compte $compte;
        private readonly DateTime $date;
        private readonly ?CarteBancaire $carte;

        public function __construct(TypeTransaction $type, string $motif, Compte $compte, MontantTransaction $montant, DateTime $date = new DateTime(), ?CarteBancaire $carte = null)
        {
            $this->type = $type;
            $this->motif = $motif;
            $this->montant = $montant;
            $this->compte = $compte;
            $this->date = $date;
            $this->carte = $carte;
        }
        public function getIdTransaction() : int
        {
            return $this->idTransaction;
        }
        public function getType() : TypeTransaction
        {
            return $this->type;
        }
        public function getMotif() : string
        {
            return $this->motif;
        }
        public function getMontant() : MontantTransaction
        {
            return $this->montant;
        }
        public function getCompte() : Compte
        {
            return $this->compte;
        }
        public function getDate() : DateTime
        {
            return $this->date;
        }
        public function getCarte() : CarteBancaire
        {
            return $this->carte;
        }
        public function setMotif(string $motif){
            $this->motif = $motif;
        }
    }