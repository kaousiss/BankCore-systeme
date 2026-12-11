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
    }