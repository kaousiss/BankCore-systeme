<?php

    //include '../ValeurObjet';
    class Client
    {
        private ?int $id;
        private string $nom;
        private EmailClient $email;
        private DateNaissanceClient $dateNaissance;
        private TelClient $telephone;
        private string $adresse;
        private ?StatutClient $statut;
        private NombreCompte $nbCompte;

        public function __construct(
            string $nom, 
            EmailClient $email,
            DateNaissanceClient $dateNaissance,
            TelClient $telephone, 
            string $adresse, 
            ?StatutClient $statut = new StatutClient('ACTIF'),
            ?int $id = null
            )
        {
            $this->id = $id;
            $this->nom = $nom;
            $this->email = $email;
            $this->dateNaissance = $dateNaissance;
            $this->telephone = $telephone;
            $this->adresse = $adresse;
            $this->statut = $statut;
            $this->nbCompte = new NombreCompte(0);
        }
/**
     * *
     *Zone des getters
     * *
     *Zone des setters
     * *
     *Zone des methodes 
 */
        public function getId() : ?int
        {
            return $this->id;
        }
        public function getNom() : string
        {
            return $this->nom;
        }
        public function getEmail() : EmailClient
        {
            return $this->email;
        }
        public function getDateNaissance() : DateNaissanceClient
        {
            return $this->dateNaissance;
        }
        public function getTelephone() : TelClient
        {
            return $this->telephone;
        }
        public function getAdresse() : string
        {
            return $this->adresse;
        }
        public function getStatut() : ?StatutClient
        {
            return $this->statut;
        }
        public function getNbCompte(): NombreCompte
        {
            return $this->nbCompte;
        }
        public function setNom(string $nom)
        {
            $this->nom = $nom;
        }
        public function setEmail(EmailClient $email)
        {
            $this->email = $email;
        }
        public function setDateNaissance(DateNaissanceClient $dateNaissance){
            $this->dateNaissance = $dateNaissance;
        }
        public function setTelephone(TelClient $telephone)
        {
            $this->telephone = $telephone;
        }
        public function setAdresse(string $adresse)
        {
            $this->adresse = $adresse;
        }
        public function setNbCompte(NombreCompte $nbCompte){
            $this->nbCompte = $nbCompte;
        }
        public function estActif(): bool{
            if(strcmp($this->statut->getStatut(),$this->statut::ACTIF)== 0) return true;
            return false;
        }

        public function suspendre(){
            $this->statut->setStatut($this->statut::SUSPENDU);
        }

        public function activer(){
            $this->statut->setStatut($this->statut::ACTIF);
        }

        public function peutAvoirCompte(): bool
        {
            if($this->estActif() && $this->nbCompte->getNbCompte() < 5) return true;
            return false;
        }

        public function __toString(): string
        {
            $id = $this->id ?? 'Non défini';
            $statut = $this->statut ? $this->statut->getStatut() : 'Non défini';
            return sprintf(
                "Client [ID: %s, Nom: %s, Email: %s, Date de naissance: %s, Téléphone: %s, Adresse: %s, Statut: %s, Nb comptes: %d]",
                $id,
                $this->nom,
                $this->email->getEmail(),
                $this->dateNaissance->getDateNaissance()->format('Y-m-d'),
                $this->telephone->getTelephone(),
                $this->adresse,
                $statut,
                $this->nbCompte->getNbCompte()
            );
        }
    }
    