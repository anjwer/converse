gestion de rôles 

- visiteur : 
 voir liste des chaussures 
 voir fiche des chaussures

- utilisateur 
  voir liste des chaussures 
  voir fiche des chaussures 
  crud chaussures
  creation de commande pour un client 
  validation d'une commande 
  voir liste des commandes 
  voir fiche d'une commande 
 voir liste des clients 
 voir fiche d'un client

- gestionnaire 
  voir le dashboard 
    - meilleurs ventes trié par période 
    - évolution du CA
    - alerte baisse de vente
  
  voir liste des chaussures 
  voir fiche des chaussures 
 voir liste des clients 
 voir fiche d'un client

- administrateur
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
  - [ ] Liste
    - [ ] Tri
    - [ ] Recherche
    - [ ] Filtre
    - [ ] Pagination
  - [ ] Détail
  - [ ] Formulaire (ajout / modification avec lignes de commande)
  - [ ] Suppression

#### Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [ ] | … | … |
| Création d'une commande avec plusieurs lignes | [ ] | … | … |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | … | … |
| Total de la commande recalculé à chaque modification des lignes | [ ] | … | … |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | … | … |
| Liste et détail d'une commande avec le client et les lignes | [ ] | … | … |
| Un utilisateur ne modifie que ses propres commandes | [ ] | … | … |
| Annulation d'une commande par le gestionnaire | [ ] | … | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

…


### Niveau 3
- [ ] Mot de passe oublié par email
- [ ] Journal des actions

### Détails & Transverse
- [ ] Navigation
  - [ ] Menu personnalisé par rôle
  - [ ] Page 404
- [ ] Suppression
  - [ ] Ajouter une confirmation avant suppression
- [ ] Retour utilisateur
  - [ ] Messages d'erreurs / succès

---

## Conventions pour éviter les conflits Git
- Séparer les routes par module (`routes/product.php`, `routes/dashboard.php`, `routes/auth.php`, `routes/order.php`, `routes/customer.php`).
- Isoler les contrôleurs et vues par domaine (`product/`, `dashboard/`, `profile/` pour A ; `auth/`, `order/`, `customer/`, `layout/` pour N).
- Synchroniser régulièrement avec de petits commits ciblés dès qu'un model ou un helper est prêt.