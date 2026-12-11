gestion de rôles 

- visiteur : 
 voir liste des chaussures 
 voir fiche des chaussures

- utilisateur/ employee 
  voir liste des chaussures 
  voir fiche des chaussures 
  crud chaussures
  creation de commande pour un client 
  validation d'une commande 
  voir liste des commandes 
  voir fiche d'une commande 
 voir liste des clients 
 voir fiche d'un client

- gestionnaire/ manager
  voir le dashboard 
    - meilleurs ventes trié par période 
    - évolution du CA
    - alerte baisse de vente
  
  voir liste des chaussures 
  voir fiche des chaussures 
 voir liste des clients 
 voir fiche d'un client

- administrateur/ admin
  voir liste des comptes 
  voir fiche d'un compte 
 changer les droits pour un compte
 voit les historiques des actions
 crud profil


# vraie todo 
---

## Logique d'équilibrage
- **A** pose la couche données (**models**), gère le module **Produit** (CRUD + tri/recherche/filtre/pagination), le **Tableau de bord** (requêtes SQL d'agrégation par période), le **Profil** et les fonctionnalités avancées **Corbeille** et **Historique**.
- **N** porte la sécurité et la structure transversale (**Authentification**, **Autorisation par rôle**, **Navigation / 404 / Messages flash / Confirmation suppression**), les modules **Commande** (CRUD + tri/recherche/filtre/pagination) et **Client** (même pattern CRUD réutilisable), ainsi que **Mot de passe oublié par email** et le **Journal des actions**.

---

## Ordre d'exécution en parallèle

### Phase 1 : Fondations & Accès
* **A** : Création des models Flight (`role`, `user`, `customer`, `category`, `color`, `model`, `product`, `orders`, `order_line`) + Base de la corbeille / suppression logique (soft delete).
* **N** : Authentification (connexion, inscription, déconnexion, réinitialisation du mot de passe) + Autorisation par rôle (visiteur, employé, gestionnaire, administrateur) + Page 404 + Messages flash + Confirmation avant suppression.

### Phase 2 : Cœur métier
* **A** : Gestion des produits (CRUD + tri, recherche, filtre, pagination) + Tableau de bord (meilleures ventes et évolution du CA par période) + Mise à jour du profil.
* **N** : Gestion des commandes (CRUD + tri, recherche, filtre, pagination) + Gestion des clients (CRUD rapide par réutilisation) + Menu personnalisé par rôle.

### Phase 3 : Fonctionnalités avancées
* **A** : Corbeille (restauration / suppression définitive) + Historique.
* **N** : Mot de passe oublié par email + Journal des actions.

---

## To-Do détaillée — A

### Niveau 1
- [x] Création des models sur Flight (`role`, `user`, `customer`, `category`, `color`, `model`, `product`, `orders`, `order_line`)

#### Nettoyage affichage 
- [x] header 
  - [x] enlever la banière de free shipping
  - [x] mettre les bonnes catégories  
- [x] body 
  - [x] remplacer new arrivals par produit limit 4
  - [x] commenter best sellers 
  - [x] commenter les free shipping ...
- [x] footer
  - [x] commeter newsletter
  - [x] changer le copyright 

### Niveau 2
- [ ] Produit
  - [x] Liste
    - [x] Tri
    - [x] Recherche
    - [x] Filtre
    - [x] Pagination
  - [x] Détail
  - [x] Formulaire (ajout / modification)
  - [ ] Suppression
- [x] Tableau de bord
  - [x] Meilleures ventes filtrables par période
  - [x] Évolution du CA filtrable par période
- [ ] Profil
  - [ ] Mise à jour du profil

- [ ] Produit
  - [ ] ajouter colonne stock 
  - [ ] rendre le chemin d'ajout inaccessible pour les visiteurs 
  - [x] séparation de produit et de modèle 
- [ ] Tableau de bord
  - [x] KPI : commandes du jour 
  - [x] Chiffre d'affaire 
  - [ ] Commandes en attente 
  - [x] Choix de la période 


### Niveau 3
- [ ] Corbeille
- [ ] Historique

---

## To-Do détaillée — N

### Niveau 1
- [x] Authentification
  - [x] Connexion
  - [x] Inscription
  - [x] Déconnexion
  - [x] Réinitialisation du mot de passe
- [x] Autorisation (contrôle d'accès aux pages)
  - [x] Actions réservées au visiteur
  - [x] Actions réservées à l'employé
  - [x] Actions réservées au gestionnaire
  - [x] Actions réservées à l'administrateur
- [x] Gestion des clients
  - [x] Liste
  - [x] Détail
  - [x] Formulaire (ajout / modification)
  - [x] Suppression
##### more
[wip] * le contact mbola tsy mety tsara fa mandray rehetra: atao misy format: +261 XX XXX XX fa tonga de le XX fotsiny no ampidirina
[ok] * le CSS mba atao tsaratsara svp
[ok] * atao en anglais le page CLIENTS

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | ETU 1 | 07/12/26 |
| Pagination | [x] | ETU 1 | 07/12/26 |
| Détail | [x] | ETU 1 | 07/12/26 |
| Page 404 pour un identifiant inexistant | [x] | ETU 1 | 07/12/26 |
| Formulaire de création avec validation côté serveur | [wip] | ETU 1 | 07/12/26 | 
| Modification | [x] | ETU 1 | 07/12/26 |
| Suppression avec confirmation | [X] | ETU 1 | 07/12/26 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | ETU 1 | 07/12/26 |
| Connexion avec mot de passe haché | [X] | ETU 1 | 07/12/26 |
| Déconnexion | [X] | ETU 1 | 07/12/26 |
| Protection des pages selon le rôle | [X] | ETU 1 | 07/12/26 |
| Contrôle des droits sur chaque route | [X] | ETU 1 | 07/12/26 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**


### Niveau 2
- [ ] Commande
  - [x] Liste des commandes de l'employé connecté
    - [x] Tri
    - [x] Recherche
    - [x] Filtre
    - [x] Pagination
    - [ ] recherche textelle avec delai de declenchement 
  - [x] Détail en lecture seule
  - [x] Formulaire d'ajout avec lignes de commande
  - [x] Formulaire de modification des commandes
  - [ ] Annulation (fa tsy suppression) par le gestionnaire
    (ze commande tsy mbola payé ihany no afaka annuléna)

#### Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | ETU 1 | 08/12/26 |
| Création d'une commande avec plusieurs lignes | [x] | ETU 1 | 08/12/26 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | ETU 1 | 08/12/26 |
| Total de la commande recalculé à chaque modification des lignes | [x] | ETU 1 | 08/12/26 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | ETU 1 | 08/12/26 |
| Liste et détail d'une commande avec le client et les lignes | [x] | ETU 1 | 08/12/26 |
| Un utilisateur ne modifie que ses propres commandes | [x] | ETU 1 | 08/12/26 |
| Un utilisateur ne consulte que ses propres commandes | [x] | ETU 1 | 08/12/26 |
| Annulation d'une commande par le gestionnaire | [ ] | ETU 1 | 08/12/26 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme de `quantity × unit_price` pour toutes les lignes de commande.
Lors de la création, `unit_price` est copié depuis le prix courant du produit.
Le montant historique reste ainsi inchangé si le prix du produit évolue.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

La commande de l'utilisateur 4 n'est pas retournée à l'utilisateur 3 (résultat `null`, donc 404).
L'utilisateur 3 peut lire sa propre commande.


### Niveau 3
- [x] Mot de passe oublié par email
- [x] Journal des actions

### Détails & Transverse
- [x] Navigation
  - [x] Menu personnalisé par rôle
  - [x] Page 404
- [x] Suppression
  - [x] Ajouter une confirmation avant suppression
- [x] Retour utilisateur
  - [x] Messages d'erreurs / succès

---

### More todo
À faire en premier (sécurité et cohérence, vite réglé)
Protéger les routes : /dashboard (gestionnaire seul), /products/create, /products/@id/edit et les envois POST des produits (employé seul). 
Masquer aussi « Add product » et « Edit » pour les autres rôles.
seed.php : ajouter $ds = DIRECTORY_SEPARATOR; en tête et supprimer le fichier vide app/config....databasedatabase.sqlite.
<!-- Formulaire client : finir la validation côté serveur et le format du contact (marqué « wip »). -->

#### Étape 1 : Produits (A)
Ajouter la colonne stock (avec CHECK (stock >= 0)) au schéma, au formulaire et à la liste.
Suppression d'un produit : voir l'etape 5.

#### Étape 2 : Commandes (N)
Annulation d'une commande par le gestionnaire. Aujourd'hui seul le propriétaire peut annuler une commande en attente.
Suppression d'une commande.

#### Étape 3 : Tri, recherche, filtres (N et A)
<!-- Délai de déclenchement sur la recherche, pour qu'elle parte à la frappe sans spammer le serveur. -->
<!-- Filtre par date sur la liste des commandes. -->
Test avec un grand nombre de lignes (nombre et temps) à noter dans le fichier.

#### Étape 4 : Formulaires (N et A)
Protection contre le double envoi (désactiver le bouton après le clic).

#### Étape 5 : Suppression logique et définitive (A, en partie N)
Ajouter deleted_at sur les entités concernées, remplir ce champ à la suppression normale, et faire ignorer les lignes supprimées par les listes et les recherches.
Suppression définitive réservée à l'administrateur (c'est la Corbeille du todo, niveau 3 de A).
Choisir et documenter la règle pour les données liées. Aujourd'hui, un client avec des commandes ne peut pas être supprimé.

#### Étape 6 : Tableau de bord (A)
Indicateurs « commandes du jour » et « commandes en attente ».
Alerte baisse de ventes (dans votre todo de départ).
Vérifier que les totaux sont identiques à ceux des listes. Le tableau de bord compte toutes les commandes, annulées comprises, alors que les listes sont filtrées par utilisateur.

#### Étape 7 : Profil (A)
Modifier son nom et son e-mail.
N'accepter aucun champ « rôle » dans la requête, et noter le test dans le fichier.

#### Étape 8 : Navigation et retours (N)
<!-- Fil d'Ariane sur tous les détails et formulaires. Il manque sur le formulaire client. -->
Message de succès ou d'erreur après chaque action. Il manque après la création ou la modification d'un produit.
Indicateur de chargement après une action.
Liste vide avec une consigne.
Aucune trace technique visible.
Test du retour arrière et du rafraîchissement sur les écrans principaux.

#### Étape 9 : Design
Charte d'une page (logo, couleurs, ton des messages), composants cohérents, contraste mesuré avec un outil, affichage sur téléphone.
Test du parcours « prendre une commande » par une personne extérieure au binôme.

#### Étape 10 : Jalon final
Dépôt Git propre, README à jour, schema.sql et seed à jour (y compris level3.sql).
Maquettes, charte et note de recherche (avec sources) dans le dépôt.
Jouer le scénario de démonstration complet.
Niveau 3 restant
Corbeille (A) : voir l'étape 5.
Historique (A) : le journal des actions (N) couvre déjà l'historique visible par l'administrateur. Vérifiez avec votre binôme si « Historique » est la même chose ou une autre fonction.
À clarifier
Pour l'administrateur, votre liste de rôles prévoit la liste et la fiche des comptes, le changement de droits et le CRUD profil. Aucun de ces points n'apparaît dans le todo, et l'administrateur n'a aujourd'hui que le journal.

## Conventions pour éviter les conflits Git
- Séparer les routes par module (`routes/product.php`, `routes/dashboard.php`, `routes/auth.php`, `routes/order.php`, `routes/customer.php`).
- Isoler les contrôleurs et vues par domaine (`product/`, `dashboard/`, `profile/` pour A ; `auth/`, `order/`, `customer/`, `layout/` pour N).
- Synchroniser régulièrement avec de petits commits ciblés dès qu'un model ou un helper est prêt.