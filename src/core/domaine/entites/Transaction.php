<?php 
    class Transaction{
        private readonly ?int $idTransaction;
        private readonly TypeTransaction $type;
        private string $motif;
        private readonly MontantTransaction $montant;
        private readonly Compte $compte;
        private readonly DateTime $date;
        private readonly ?CarteBancaire $carte;

        public function __construct(TypeTransaction $type, string $motif, Compte $compte, MontantTransaction $montant, DateTime $date = new DateTime(), ?CarteBancaire $carte = null, ?int $idTransaction = null)
        {
            $this->idTransaction = $idTransaction;
            $this->type = $type;
            $this->motif = $motif;
            $this->montant = $montant;
            $this->compte = $compte;
            $this->date = $date;
            $this->carte = $carte;
        }
        public function getIdTransaction() : ?int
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
        public function getCarte() : ?CarteBancaire
        {
            return $this->carte;
        }
        public function setMotif(string $motif){
            $this->motif = $motif;
        }

        public function __toString(): string
        {
            $id = $this->idTransaction ?? 'Non défini';
            $numCompte = $this->compte->getNumCompte() ? $this->compte->getNumCompte()->getNumero() : 'Non défini';
            $carte = $this->carte ? (string) $this->carte : 'Aucune';
            return sprintf(
                "Transaction [ID: %s, Type: %s, Montant: %d, Motif: %s, Date: %s, Compte: %s, Carte: %s]",
                $id,
                $this->type->getType(),
                $this->montant->getMontant(),
                $this->motif,
                $this->date->format('Y-m-d'),
                $numCompte,
                $carte
            );
        }
    }