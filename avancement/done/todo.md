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
 voir les mouvements de stock   <- ajouté (route /stock existante)

- gestionnaire/ manager
  voir le dashboard 
    - meilleurs ventes trié par période 
    - évolution du CA
    - alerte baisse de vente
  
  voir liste des chaussures 
  voir fiche des chaussures 
 voir liste des clients 
 voir fiche d'un client
 annuler une commande non payée   <- à confirmer (voir "À trancher")

- administrateur/ admin
  voir liste des comptes 
  voir fiche d'un compte 
 changer les droits pour un compte
 voit les historiques des actions   (= /journal)
 crud profil
 voir les mouvements de stock   <- ajouté (route /stock existante)


# vraie todo 
Mis à jour le 11/12/2026 d'après converse_actu.zip.
Légende : [x] fait · [ ] à faire · [wip] en cours · (A) / (N) = responsable proposé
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
* [x] **N** : Mot de passe oublié par email + Journal des actions.

---

## À faire en premier (bugs et incohérences trouvés dans converse_actu)
- [ ] (A) `ProductController::delete` : supprimer les 2 lignes restées après la fusion (`Audit::log(... $product->id)` et `redirect('/products/model/' . $modelId)`, variables inexistantes) ; mettre l'audit au bon endroit
- [ ] (A) Journaliser dans `saveProduct` (`product.create` / `product.update`) et dans `delete` (`product.delete`) : actuellement aucune de ces actions n'est écrite
- [x] (N) `routes.php` : `require routes/journal.php` est écrit deux fois, en supprimer un
- [ ] (A) Après suppression d'un produit réussie, vérifier qu'il n'y a pas de double redirection
- [x] (N) Le rôle est gardé en session : un changement de droits ne s'applique qu'à la reconnexion (relire le rôle en base à chaque requête, ou le documenter)
- [x] (N) Limiter les tentatives de connexion (non fait)
  - [x] seul celui qui a dépassé le nombre de tentative ne peut plus se connecter
- [ ] (N) Interface : **=> Langue = anglais partout!!** choisir une langue (anglais pour les produits/commandes/dashboard, français pour clients/connexion/journal) ; sera nécessaire pour l'étape "langue" 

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
- [x] Produit
  - [x] Liste
    - [x] Tri
    - [x] Recherche
    - [x] Filtre
    - [x] Pagination
  - [x] Détail
  - [x] Formulaire (ajout / modification)
  - [wip] Suppression : la route et le bouton existent, mais bug (voir "À faire en premier") et pas de suppression logique
  - [ ] Recherche des produits avec délai de déclenchement (la liste des commandes l'a déjà : `order/list.js`)
- [x] Tableau de bord
  - [x] Meilleures ventes filtrables par période
  - [x] Évolution du CA filtrable par période
  - [ ] Décider si le CA exclut les commandes annulées (aujourd'hui elles sont incluses)
  - [ ] Vérifier que les totaux sont identiques à ceux des listes (le dashboard compte tous les employés, la liste ne montre que les siennes)
- [wip] Profil
  - [x] Mise à jour d'un compte par l'administrateur (`/profiles`)
  - [ ] Profil personnel : modifier son nom et son e-mail (n'existe pas)
  - [ ] Aucun champ « rôle » accepté dans le profil personnel + test à noter dans le suivi

- [x] Produit
  - [x] ajouter colonne stock 
  - [x] rendre le chemin d'ajout inaccessible pour les visiteurs 
  - [x] séparation de produit et de modèle 
  - [x] mouvements de stock (`stock_movement`, écran `/stock`)
- [x] Tableau de bord
  - [x] KPI : commandes (période choisie)
  - [x] Chiffre d'affaire 
  - [x] Commandes en attente (compteur par statut, `draft` par défaut)
  - [x] Choix de la période 
  - [ ] Alerte baisse de vente (demandée dans le rôle gestionnaire, absente)

- [ ] Suppression logique : colonne `deleted_at` sur `customer`, `product`, `orders` (au minimum), listes et recherches qui ignorent les lignes supprimées, règle des données liées à écrire (étape 5 du niveau 2)

### Niveau 3
- [ ] Corbeille
  - [ ] Écran de la corbeille (éléments avec `deleted_at` rempli)
  - [ ] Restauration d'un élément
  - [ ] Suppression définitive depuis la corbeille, réservée à l'administrateur
  - [ ] Restauration et suppression définitive écrites dans le journal
  - [ ] Règle des données liées à la restauration + réponse à « vider la corbeille automatiquement ? » (voir le suivi partie 2)
  - [ ] Suppressions (produits : bug ; logiques et définitives : à faire avec la corbeille)
- [x] Historique des changements de statut des commandes (table `order_status_history` : commande, ancien statut, nouveau statut, utilisateur, date)
  - [x] Écriture automatique dans `Orders::updateStatus`
  - [x] Affichage chronologique dans `order/detail.php`
- [ ] Alertes du tableau de bord
  - [ ] Stock bas avec un seuil, calcul en SQL, texte + icône, lien vers la liste filtrée
  - [ ] Commandes en retard (définir le critère), même présentation, lien vers la liste filtrée
  - [ ] Filtre « stock bas » sur la liste des produits et filtre « en retard » sur la liste des commandes, pour que les liens aient une cible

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
[wip] * le contact : format +261 XX XXX XX (aujourd'hui seulement « 11 caractères maximum ») : `CustomerController::validate`, accepter les chiffres et l'indicatif, garder seulement XX XXX XX si l'indicatif est omis, mettre le même message dans le formulaire et dans `customer.js`
[ok] * le CSS mba atao tsaratsara svp
[ok] * atao en anglais le page CLIENTS  (à revoir : les pages clients sont en français : « Client créé », « 11 caractères maximum », URLs `/clients`, `/nouveau`)

### Niveau 2
- [wip] Commande
  - [x] Liste des commandes de l'employé connecté
    - [x] Tri
    - [x] Recherche
    - [x] Filtre (statut et dates)
    - [x] Pagination
    - [x] recherche textuelle avec délai de déclenchement (500 ms)
  - [x] Détail en lecture seule
  - [x] Formulaire d'ajout avec lignes de commande
  - [x] Formulaire de modification des commandes
  - [x] Annulation (pas suppression) par le gestionnaire : seules les commandes `draft` (non payées) peuvent être annulées
    - [x] Le gestionnaire accède aux commandes de tous les employés par `/orders`, sans changer le `/cart` réservé à chaque employé
      - [x] Accès à la liste depuis le menu du gestionnaire
      - [x] Seules les commandes annulées peuvent être supprimées
    - [x] Étendre `Orders::updateStatus` (aujourd'hui `WHERE id_user = ?`)
  - [x] Suppression logique d'une commande par le gestionnaire
  - [ ] Test avec un grand nombre de lignes : fait pour la liste (100 000 commandes : 90 à 160 ms) ; à recopier avec l'accord du binôme

#### Étape 4 : Formulaires
- [x] Protection contre le double envoi (désactiver le bouton après le clic dans `forms.js`) sur tous les formulaires, y compris la commande
- [wip] Validation de chaque formulaire côté serveur au moins aussi stricte que côté client (client : format du contact)

#### Étape 8 : Navigation et retours
- [x] Fil d'Ariane manquant : liste des clients, formulaire produit, détail du modèle, pages d'authentification
- [ ] Indicateur de chargement ou retour visuel après un clic
- [ ] Test du bouton « retour » et du rafraîchissement sur les écrans principaux, à noter dans le suivi
- [ ] Aucune trace technique visible (désactiver l'affichage des erreurs en production, vérifier la page d'erreur 500)

### Niveau 3
- [x] Mot de passe oublié par email
- [x] Journal des actions
  - [x] Écran `/journal` avec filtres (action, utilisateur, date) et pagination
  - [x] Connexions échouées, changements de rôle
- [x] Vérification de l'adresse e-mail
  - [x] Colonne `email_verified_at`
  - [x] Lien envoyé à l'inscription (jeton haché, usage unique, expiration de 24 h)
  - [x] Renvoi du lien
  - [x] Connexion bloquée avant vérification ; catalogue public reste accessible
  - [x] Changement d'adresse : nouvelle adresse vérifiée avant remplacement, ancienne conservée jusque-là (profil personnel et gestion admin)
- [x] Transitions de statut : le contrôle côté serveur existe ; ajouter le rôle gestionnaire si décidé
- [x] Préférences de l'utilisateur
  - [x] Table `user_preference` (langue, notifications)
  - [x] Textes en deux langues (fichiers `app/lang/fr.php` et `en.php`, fonction `t()`)
  - [x] Notifications activables / désactivables
  - [x] Test : retrouver ses préférences après une connexion depuis un autre navigateur
- [x] Gestion de la perte de connexion
  - [x] Message clair, saisie conservée, bouton « Réessayer », détection `navigator.onLine`
  - [x] Clé d'envoi à usage unique pour qu'un nouvel essai ne crée pas de doublon (commande, client, produit)
  - [x] Test : réseau coupé dans les outils du navigateur (création client ; saisie préservée, bouton de réessai puis état en ligne rétabli)

### Détails & Transverse
- [x] Navigation
  - [x] Menu personnalisé par rôle
  - [x] Page 404
- [x] Suppression
  - [x] Ajouter une confirmation avant suppression
- [x] Retour utilisateur
  - [x] Messages d'erreurs / succès
  - [x] Message après création ou modification d'un produit (« Product created » / « Product updated »)
  - [x] Liste vide avec une consigne : les listes produits, commandes et clients ont un message, mais seul « You have not created any orders yet » oriente l'utilisateur ; ajouter un lien vers l'action (ex. « Ajouter un client »)

---

## À deux : Design, contrôle qualité et jalons
- [ ] Design finalisé : charte d'une page (logo, couleur principale, couleur d'accent, ton des messages), composants cohérents (3 niveaux de boutons au maximum), contraste mesuré avec un outil (noter la valeur), affichage sur téléphone, parcours « prendre une commande » testé par une personne extérieure
- [ ] Contrôle qualité : aucun secret dans Git, droits vérifiés sur chaque route (y compris `/stock`, `/journal`, corbeille, préférences), base recréée de zéro sans erreur, parcours relus sur téléphone et ordinateur, liste des fonctions non terminées dans le `README`
- [ ] Jalons : dépôt propre, `README` à jour (installation, lancement, comptes de démonstration, envoi des e-mails), `schema.sql` et `seed.sql` à jour, maquettes et charte dans le dépôt, note de recherche avec sources
- [ ] Scénarios de démonstration (niveaux 2 et 3) joués sans erreur
- [ ] Compléter les suivis : date des séances, durées, adresse du dernier commit, textes personnels (« notions apprises », « évolution du travail avec l'IA »)

---

## À trancher à deux
1. Le gestionnaire peut-il voir toutes les commandes (pour les annuler) ? Le tableau des droits dit non, le todo demande l'annulation.
2. Le statut `delivered` (livrée) du modèle d'origine n'existe pas dans le code (seulement `draft`, `validated`, `cancelled`) : faut-il l'ajouter ?
3. Suppression logique : quelles tables ? règle des données liées ?
4. Seuil de stock bas et critère de « commande en retard ».
5. Les commandes annulées comptent-elles dans le chiffre d'affaires ?
6. Qui (ETU 1 ou ETU 2) a réalisé les étapes marquées « à confirmer » dans les suivis ?

---

## Conventions pour éviter les conflits Git
- Séparer les routes par module (`routes/product.php`, `routes/dashboard.php`, `routes/auth.php`, `routes/order.php`, `routes/customer.php`) : aujourd'hui produits, commandes, tableau de bord, stock, profils et modèles sont encore dans `routes.php` ; à déplacer si les conflits reviennent.
- Isoler les contrôleurs et vues par domaine (`product/`, `dashboard/`, `profile/` pour A ; `auth/`, `order/`, `customer/`, `layout/` pour N).
- Synchroniser régulièrement avec de petits commits ciblés dès qu'un model ou un helper est prêt.
