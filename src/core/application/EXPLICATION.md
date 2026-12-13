# Fiche pour présenter la couche application

> Fichier à lire avant de passer au tableau. Tout est écrit simplement, mot pour mot.

## 1. Une phrase pour commencer

> « La couche application, c'est la partie qui reçoit les demandes du client et qui
> orchestre le domaine. Elle ne contient aucune règle métier : elle demande au domaine
> de faire le travail, puis elle sauvegarde le résultat. »

## 2. Les 4 étapes à retenir (le plus important)

Dans **chaque** méthode de `BanqueUseCase`, on retrouve toujours le même schéma :

| Étape | Ce que je fais | Exemple de code |
|---|---|---|
| 1 | Je reçois les informations | `effectuerDepot(int $idCompte, int $montant)` |
| 2 | Je charge l'objet du domaine via un port | `$compte = $this->comptes->compte($idCompte);` |
| 3 | Je demande au domaine de travailler | `$compte->deposer($montant);` |
| 4 | Je sauvegarde avec les ports | `$this->comptes->creerCompte($compte);` |

**À dire au prof :** « Je ne calcule pas le solde moi-même. Je dis au compte de se
débrouiller, parce que la règle est dans le domaine. »

## 3. L'analogie du restaurant

- Le **domaine** = le **cuisinier** : il connaît la recette (les règles métier).
- L'**application** = le **serveur** : il prend la commande et la transmet au cuisinier.
- Les **ports** = le **téléphone vers le frigo** : le serveur demande les ingrédients
  sans savoir où ils sont exactement (la base de données).
- La **présentation** = le **menu** : ce que voit le client.

## 4. Les 8 méthodes de ma classe

| Méthode | Ce qu'elle fait, en une phrase |
|---|---|
| `inscrireClient(...)` | Vérifie email/âge/téléphone, crée un `Client`, le sauvegarde. |
| `ouvrirCompte($idClient, $type)` | Vérifie l'éligibilité, crée un `Compte`, met à jour le nombre de comptes. |
| `emettreCarte(...)` | Vérifie le numéro/CVV, crée une `CarteBancaire` liée au compte. |
| `effectuerDepot($idCompte, $montant)` | Demande au compte d'augmenter son solde, enregistre la transaction. |
| `effectuerRetrait($idCompte, $montant)` | Demande au compte de diminuer son solde (le domaine refuse si solde insuffisant). |
| `bloquerCarte($idCarte)` | Demande à la carte de se désactiver, puis la sauvegarde. |
| `consulterSolde($idCompte)` | Renvoie le solde du compte. |
| `consulterTransactions($idCompte)` | Renvoie la liste des dépôts/retraits du compte. |

## 5. Petit discours à apprendre (environ 1 minute)

> « Ma partie est la couche application. J'ai une classe qui s'appelle `BanqueUseCase`.
> Elle contient huit cas d'utilisation : inscrire un client, ouvrir un compte, émettre
> une carte, déposer, retirer, bloquer une carte, consulter le solde et consulter
> les opérations.
>
> Le point important, c'est que ma classe ne connaît pas les règles bancaires.
> Par exemple pour un retrait, je charge le compte, puis je lui dis `$compte->retirer(montant)`.
> C'est le compte qui vérifie qu'il a assez d'argent. Si ce n'est pas le cas, il lève
> une exception. Ensuite je sauvegarde le compte et j'enregistre l'opération.
>
> Pour communiquer avec la base de données, j'utilise des interfaces qu'on appelle
> des ports. Ma couche dit ce dont elle a besoin, sans écrire de SQL. C'est le principe
> de l'architecture hexagonale : le domaine est au centre et ne dépend de rien.
>
> Pour tester sans base de données, j'ai créé dans le dossier `test` de fausses classes
> qui simulent la base. Le test montre qu'après un dépôt de 10 000 et un retrait de
> 6 000, le solde est bien 4 000, et qu'un retrait de 5 000 est refusé. »

## 6. Questions que le prof peut poser

**Q : Où sont les règles métier ?**
R : Dans le domaine. Par exemple `Compte::retirer()` vérifie le solde, et
`EligibiteService` vérifie qu'un client peut avoir un compte.

**Q : C'est quoi un port ?**
R : Une interface. Mon application demande « donne-moi le compte numéro 1 » sans
savoir si les données viennent de MySQL, d'un fichier ou de la mémoire.

**Q : Pourquoi ne pas écrire le SQL directement ici ?**
R : Parce que l'architecture hexagonale sépare les couches. Si on change de base de
données, on ne touche pas à mes cas d'utilisation.

**Q : Comment tu testes sans base ?**
R : Avec `test/cas-utilisation.php` : les classes `Memoire...` simulent la base.

**Q : Pourquoi tu renvoies directement les objets du domaine ?**
R : Pour rester simple au niveau de notre projet scolaire. Dans une vraie application,
on renverrait des DTO pour ne pas exposer le domaine à l'extérieur.

**Q : Quelle est la différence avec le service de domaine ?**
R : Le service de domaine contient une règle métier qui ne concerne pas une seule
entité. Moi, je fais juste de l'orchestration.

## 7. Deux informations à ne pas oublier

1. **PHP 8.1 minimum** : les entités du domaine utilisent `readonly`. La machine locale
   a PHP 8.0, il faudra mettre XAMPP à jour pour lancer le test.
2. **L'infrastructure reste à faire** par un autre collègue : il doit implémenter
   les 4 ports existants et le nouveau `ConsultationPort`. Mes méthodes
   `creerCompte` / `creerCarte` / `enreigistrerClient` servent aussi bien à créer
   qu'à mettre à jour (comportement « upsert »).

## 8. Astuce si tu paniques au tableau

Si tu oublies tout, dis cette phrase et montre la méthode `effectuerDepot()` :

> « Je charge, je demande au domaine, je sauvegarde. »
