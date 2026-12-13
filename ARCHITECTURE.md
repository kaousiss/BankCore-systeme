# ARCHITECTURE

`Made by Kaou`

```text
_src/
    |
    |___core/
    |       |__domain/
    |       |       |__exception/
    |       |       |       |__DomaineException.php
    |       |       |
    |       |       |__entities/
    |       |       |       |__CarteBancaire.php
    |       |       |       |__Client.php
    |       |       |       |__Compte.php
    |       |       |       |__Transaction.php
    |       |       |       
    |       |       |__objectsvaleur/
    |       |       |       |__Cvv.php
    |       |       |       |__DateExpiration.php
    |       |       |       |__EmailClient.php
    |       |       |       |__EtatCompte.php
    |       |       |       |__EtatCarte.php
    |       |       |       |__MontantTransaction.php
    |       |       |       |__NumeroCarte.php
    |       |       |       |__NumeroCompte.php
    |       |       |       |__SoldeCompte.php
    |       |       |       |__StatutClient.php
    |       |       |       |__TypeCompte.php
    |       |       |       |__TelClient.php
    |       |       |       |__TypeTransaction.php
    |       |       |
    |       |       |__services/
    |       |               |__EligibiliteService.php
    |       |       
    |       |__application/
    |               |__ports/
    |               |       |__CarteBancaireRepository.php
    |               |       |__ClientRepository.php
    |               |       |__CompteRepository.php
    |               |       |__TransactionRepository.php
    |               |__BanqueUseCase.php
    |        
    |__infrastructure/
    |       |__bdd/            (schema.sql, ConnexionPDO, ORM)
    |       |__repository/     (dépôts PDO, Unit of Work)
    |       |__lectures/       (LecturesBancaires)
    |       |__composition/    (Composition)
    |
    |__presentation/
            |__BanqueControleur.php, Vue.php, Authentification.php, acces.php
            |__vues/           (pages)
            |__adaptateurs/    (CasUsageApplication, BanqueServiceReel, EmetteurCarte)
            |__contrats/       (BanqueServiceInterface)
```
