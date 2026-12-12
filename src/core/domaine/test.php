<?php
    foreach(glob((__DIR__.'/exception/*.php'), 0)?:[] as $fichier){
        require_once $fichier;
    }

    foreach(['objetvaleur','entites','services'] as $dossier){
        foreach (glob(__DIR__.'/'.$dossier.'/*.php')?:[] as $fichier) {
            require_once $fichier;
        }
    }

    try{

        //Objet Valeur du client
        $nom = 'Moussa Traoré';
        $dateNaissance = new DateNaissanceClient(new DateTime('2007-12-30'));
        $email = new EmailClient('mousst01@gmail.com');
        $telephone = new TelClient("70090909");
        $adresse = 'Bamako';
        if(!$dateNaissance->estMajeur())
            throw new DomaineException("Vous n'êtes pas majeur");
        if(!$email->VerifierEmail())
            throw new Exception('Email invalide');
        if(!$telephone->verifierTelephone())
            throw new DomaineException('format de numero de telephone invalide: XXXXXXXX');
        
        //Client
        $client = new Client($nom, $email, $dateNaissance, $telephone, $adresse);
        $client->setNbCompte(new NombreCompte(0));
        if(!$client->estActif())
            throw new Exception("client inactif");
        if(!$client->peutAvoirCompte())
            throw new DomaineException('limite atteinte');


        //Service
        $el = new EligibiteService();
        $el->peutAvoirCompte($client);
        
        //Objet Valeur du Compte
        $type =  new TypeCompte('courant');
        if(!$type->estValide())
            throw new DomaineException('Type de compte inexistant');
        
        //Compte
        $compte = new Compte($type, $client);
        $compte->degeler();
        
        //Test deposition
        $montant = new MontantTransaction(5000);
        if(!$compte->estActif())
            throw new DomaineException('Compte inactif');
        if(!$montant->verifieMontant())
            throw new DomaineException('Montant invalide');
        
        //Deposition
        $compte->deposer($montant->getMontant());
        //Objet Valeur de la transaction
        $type = new TypeTransaction('depot');
        $motif = 'Deposition de'.$montant->getMontant().'FCFA';
        if(!$type->estValide())
            throw new DomaineException('erreur de type');
        
        //Transaction
        $transaction = new Transaction($type, $motif, $compte,  $montant);
        $montant = new MontantTransaction(1000);
        if($compte->getSolde()->getSolde() < $montant->getMontant())
            throw new DomaineException('Solde inferieur au montant');
        
        //Objet valeur Carte Bancaire 
        $numCarte = new NumeroCarte("1234-1234-1234-1234");
        if(!$numCarte->estValide())
            throw new DomaineException('Numéro de carte invalide');
        $cvv = new Cvv('023');
        if(!$cvv->estValide())
            throw new DomaineException('CVV invalide');
        
        //Carte Bancaire
        $carte = new CarteBancaire($numCarte, $cvv, $compte);
        $carte->desactiver();
        if(!$carte->estActif())
            throw new DomaineException("Carte inactive");
        echo "\n";
        echo 'OK';

    }
    catch(DomaineException $e){
        echo "Erreur de Domaine : ".$e->getMessage();
    }
    catch(Exception $e){
        echo 'Erreur de Domaine : '.$e->getMessage();
    }