<?php
    class Compte{
        private int $idCompte;
        private readonly NumeroCompte $numCompte;
        private SoldeCompte $Solde;
        private readonly TypeCompte $type;
        private ?EtatCompte $etat;
        private readonly Client $client;

        public function __construct(
        NumeroCompte $numCompte,
        SoldeCompte $solde,
        TypeCompte $type,
        Client $client,
        ?EtatCompte $etat = new EtatCompte('ACTIF')
    ) {
        $this->numCompte = $numCompte;
        $this->Solde = $solde;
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

    public function deposerArgent(int $montant)
    {
        $this->Solde->ajouter($montant);
    }

    public function retirerArgent(int $montant){
        $this->Solde->retirer($montant);
    }

    public function changerEtat(EtatCompte $nouvelEtat): void {
        $this->etat = $nouvelEtat;
    }
}