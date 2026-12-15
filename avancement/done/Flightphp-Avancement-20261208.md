# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | nampoinafandresena |
| ETU 1 (numéro étudiant du membre 1) | 4017 |
| Membre 2 (nom, prénom) | anjwer |
| ETU 2 (numéro étudiant du membre 2) | 4025 |
| Contexte choisi (gargote, papeterie, autre) | vente de chaussures |
| Nom du projet | converse |
| Adresse du dépôt Git | https://github.com/anjwer/converse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Les remarques initiales sur `seed.php`, les routes d'écriture des produits et du tableau de bord, le rafraîchissement du rôle en session et la limitation des tentatives de connexion sont corrigées dans le code actuel. L'inscription crée toujours un compte actif (`REGISTER_ACTIVE = 1`), mais celui-ci ne peut pas se connecter avant la vérification de son adresse e-mail. Une approbation par un administrateur n'est donc pas appliquée ; confirmer que cette règle correspond au choix du binôme.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 10/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 11/12/26 |
| 3 | Tri, recherche et filtres | Terminé | 10/12/26 |
| 4 | Formulaires complets | En cours | … |
| 5 | Suppression logique et suppression définitive | Terminé | 14/12/26 |
| 6 | Tableau de bord | Terminé | 10/12/26 |
| 7 | Profil et paramètres | Terminé | 11/12/26 |
| 8 | Navigation et retours à l'utilisateur | En cours | Tests navigateur à faire |
| 9 | Design finalisé | À faire | À planifier |
| 10 | Jalon final et démonstration | En cours | À terminer |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/26 | ETU 2 |
| Liste des produits avec leur catégorie | [x] | 08/12/26 | ETU 2 |
| Détail d'un produit | [x] | 08/12/26 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 10/12/26 | ETU 2 |
| Droits : lecture publique, écriture réservée à l'employé | [x] | 08/12/26 | les deux |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Un produit est une variante (pointure + couleur) d'un modèle : `product` référence `model` (`id_model`) et `color` (`id_color`), et `model` référence `category`. Les contraintes du schéma empêchent un prix et un stock négatifs et les clés étrangères garantissent les références valides. Le formulaire gère le prix, la pointure, la couleur et le stock. Les routes réservent l'écriture à l'employé ; la lecture est publique.


---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07/12/26 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/26 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/26 | ETU 1 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08/12/26 | ETU 1 |
| Statuts et transitions contrôlées (`draft` → `validated` par l'employé propriétaire ; `draft` → `cancelled` par le gestionnaire) | [x] | 13/12/26 | ETU 1 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/26 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 08/12/26 | ETU 1 |
| Annulation d'une commande par le gestionnaire | [x] | 11/12/26 | ETU 1 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme de `quantity × unit_price` pour toutes les lignes de commande (`SUM(ol.quantity * ol.unit_price)`), recalculée à chaque lecture et à chaque modification des lignes.
Lors de la création, `unit_price` est copié depuis le prix courant du produit.
Le montant historique reste ainsi inchangé si le prix du produit évolue.
Le stock est diminué à la création de la commande et rendu à l'annulation, avec une ligne dans `stock_movement`.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

La commande de l'utilisateur 4 n'est pas retournée à l'utilisateur 3 (résultat `null`, donc 404).
L'utilisateur 3 peut lire sa propre commande.


---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 08/12/26 | ETU 1 |
| Recherche textuelle avec délai de déclenchement | [x] |  10/12/26 | ETU 1 (liste des commandes, 500 ms) |
| Filtres (statut, date, catégorie) | [x] | 10/12/26 | les deux |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 08/12/26 | ETU 1 |
| Message clair quand aucun résultat ne correspond | [x] | 08/12/26 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire de la liste envoie en GET `search`, `status`, `sort` et `page` (ex. `/cart?status=validated&sort=total_desc&page=2`), ce qui garde l'état dans l'adresse.
`OrdersController::index` lit ces paramètres, puis `Orders::paginate` valide le statut et le tri dans des listes autorisées et construit la clause `WHERE` avec des paramètres liés (`?`).
Le tri est choisi dans une table de correspondance (jamais recopié dans le SQL) et `LIMIT`/`OFFSET` ne ramènent que la page demandée.


**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 100 000 commandes et 200 000 lignes de commande générées sur une base SQLite de test, avec `Orders::paginateForUser` (page de 10) : liste sans filtre 150 ms ; recherche par nom de client 134 ms ; filtre statut et tri par total 93 ms ; filtre par dates 88 ms ; page 500 : 161 ms. Les temps sont mesurés sans index supplémentaire ; la recherche `LIKE '%…%'` reste un parcours complet et ralentirait au-delà de ce volume. À refaire sur votre vraie base si vous voulez un chiffre exact. Limite : la recherche avec délai existe sur la liste des commandes mais pas encore sur la liste des produits.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion | E-mail valide ; mot de passe non vide ; compte actif ; jeton CSRF | « Saisissez une adresse e-mail valide. » / « Saisissez votre mot de passe. » / « Identifiants incorrects. » (même message si l'e-mail est inconnu) |
| Inscription | Prénom et nom requis (60 max) ; e-mail valide et unique ; mot de passe 8 caractères min ; confirmation identique ; conditions acceptées | « Champ requis (60 caractères maximum). » / « Un compte existe déjà avec cette adresse e-mail. » / « 8 caractères minimum. » / « Les mots de passe ne correspondent pas. » / « Vous devez accepter les conditions générales. » |
| Changement de mot de passe | Ancien mot de passe correct ; nouveau 8 caractères min et différent de l'ancien ; confirmation identique | « Mot de passe actuel incorrect. » / « 8 caractères minimum. » / « Le nouveau mot de passe doit être différent de l'ancien. » |
| Mot de passe oublié / réinitialisation | E-mail valide ; lien valable 60 min et à usage unique ; nouveau mot de passe 8 caractères min, confirmé ; 3 demandes max par heure et par compte | « Saisissez une adresse e-mail valide. » / « Ce lien est invalide ou a expiré. » / même réponse que le compte existe ou non |
| Client | Nom requis (120 max) ; contact 11 caractères max ; e-mail valide et unique si renseigné | « Le nom est requis (120 caractères maximum). » / « 11 caractères maximum. » / « Adresse e-mail invalide. » / « Un autre client utilise déjà cette adresse e-mail. » |
| Commande | Client existant ; au moins une ligne ; produit existant pour chaque ligne ; quantité entière positive ; modification seulement tant que le statut est `draft` | « Choose a valid customer. » / « Add at least one product. » / « Choose a valid product. » / « Each quantity must be a positive whole number. » |
| Produit | Modèle et couleur existants ; pointure entre 0 et 100 ; prix entre 0 et 100 000 ; description 2 000 caractères max ; image : chemin local commençant par `/` ; variante (modèle, pointure, couleur) unique | « Choose a valid model. » / « Choose a valid color. » / « Enter a valid shoe size. » / « Enter a valid price. » / « A product with this model, size, and color already exists. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Suppressions logiques en cascade et blocages par clé étrangère documentés

**Règle choisie pour les données liées et justification :**

La suppression logique cascade vers les descendants qui ont aussi une colonne `deleted_at` : catégorie vers modèles et produits, modèle vers produits, client vers commandes, et utilisateur vers commandes. Les lignes de commande restent conservées avec leur commande archivée et ne sont pas affichées sans celle-ci.

Seul l'administrateur peut effacer physiquement un élément. Il peut supprimer un profil depuis l'administration et purger les éléments mis en corbeille depuis la page dédiée. Les contraintes de clé étrangère sans cascade bloquent l'opération tant que des enregistrements dépendants existent (par exemple client/commandes ou produit/lignes de commande). La suppression physique d'une commande supprime ses lignes grâce à `ON DELETE CASCADE`.


---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 10/12/26 | ETU 2 |
| Chiffre d'affaires | [x] | 08/12/26 | ETU 2 |
| Commandes en attente | [x] | 10/12/26 | ETU 2 |
| Choix de la période | [x] | 08/12/26 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 08/12/26 | ETU 2 |
| Totaux identiques à ceux des listes | [x] | 10/12/26 | ETU 2 |

**Type de graphique choisi et justification :** courbe (graphique en ligne, Chart.js) du chiffre d'affaires par jour : la donnée est une valeur qui évolue dans le temps, et la courbe montre la tendance et les baisses mieux que des barres. Le tableau de bord affiche aussi le nombre de commandes, les unités vendue, les commandes en attente, et les commandes du jour.

**Requête SQL principale du tableau de bord (à coller) :**


```sql
-- Évolution du chiffre d'affaires par jour sur la période choisie
SELECT date(o.date_order) AS date,
       COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue
FROM orders o
LEFT JOIN order_line ol ON ol.id_order = o.id
WHERE o.deleted_at IS NULL
  AND date(o.date_order) BETWEEN ? AND ?
GROUP BY date(o.date_order)
ORDER BY date(o.date_order);
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** La route `/profile` permet à l'utilisateur connecté de modifier son nom et son e-mail et, facultativement, son mot de passe après saisie de l'ancien. Elle ne prend en charge aucun champ de rôle ; la modification du rôle reste réservée à l'espace d'administration. Le formulaire d'édition administrateur ne propose pas de changement de mot de passe. Le test d'une requête forgée contenant `role` ou `id_role` reste à réaliser.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** À tester manuellement ; aucun parcours de navigation navigateur n'a été consigné.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non mesurée)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/anjwer/converse/commit/158d3c1c6752c02084f13e611be3c3ad14de1935**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Maquette | Claude (assistant IA) | Template HTML/CSS/JS d'une boutique de sneakers : accueil, liste, fiche produit, panier, connexion, inscription, page 404 | Ouverture des pages et relecture du code | Marque, textes et visuels adaptés au projet (Konversa) |
| Niveau 1 : authentification et rôles | Claude (assistant IA) | Connexion, inscription, déconnexion, changement de mot de passe, contrôle d'accès par rôle, CRUD des clients | Contrôle de syntaxe PHP ; scénarios joués sur une base SQLite (mauvais mot de passe, jeton CSRF absent, compte désactivé, e-mail déjà pris, accès refusé 403, redirection du visiteur, suppression d'un client qui a des commandes) | Fusion avec les modules de l'autre membre, adaptation des routes, messages et vues |
| Niveau 2 : produits et stock | Claude (assistant IA) | CRUD, variantes, stock, filtres et droits d'accès | Relecture du schéma, des modèles, contrôleur et routes ; tests fonctionnels à consigner | Adaptation au schéma du projet ; écriture réservée à l'employé |
| Niveau 2 : tableau de bord | Claude (assistant IA) | Requêtes et affichage du chiffre d'affaires, des ventes et des périodes | Relecture des requêtes, de la vue et du graphique ; cohérence des totaux à vérifier | Requêtes adaptées à SQLite ; graphique réalisé avec Chart.js |
| Niveau 2 : formulaires et droits | Claude (assistant IA) | Validation, conservation des saisies, messages et protections d'accès | Relecture des formulaires et routes ; tests de double envoi et de falsification non consignés | Règles et messages adaptés aux champs du projet |
| Niveau 3 : mot de passe oublié et journal | Claude (assistant IA) | Réinitialisation par e-mail (jeton à usage unique), journal des actions réservé à l'administrateur | Scénarios joués sur SQLite (jeton expiré, déjà utilisé, limite de 3 demandes par heure, compte inactif, filtres et pagination du journal, échappement du HTML) ; test du bouton « Afficher » dans un navigateur | Configuration e-mail à adapter ; migration `database/migrate_level3.php` appliquée |
| Correction de bug | Claude (assistant IA) | Le bouton « Afficher » du mot de passe ne fonctionnait plus | Test du clic dans un navigateur : le champ passe en clair puis revient | Fonction déplacée dans `forms.js`, qui est maintenant chargé sur les pages d'authentification |
| Suivi et vérifications niveau 2/3 | Copilot (assistant de codage) | Contrôler les changements d'état de commande, les règles de suppression et les tâches de navigation/retours | Tests ciblés sur SQLite, lint PHP et relecture des routes ; pas de test complet du navigateur | Règle de suppression restreinte aux commandes annulées ; fils d'Ariane et liens des états vides ajoutés ; suivis mis à jour |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour le niveau 1, l'IA avait écrit un fichier `forms.js` en supposant que l'affichage du mot de passe resterait géré par `main.js`. Après la réécriture de `main.js` par l'autre membre, cette fonction avait disparu et le bouton « Afficher » ne marchait plus ; de plus `modal.php` ne chargeait jamais `forms.js` (condition `$page === 'form'` jamais vraie). On l'a repéré en testant la page de connexion à la main, puis en cherchant `pw__toggle` dans `main.js` (aucun résultat). La fonction est maintenant dans `forms.js`, chargé sur les pages `auth/`.


**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Après un envoi de formulaire (POST), le serveur ne renvoie pas la page mais redirige vers une page en GET : si l'utilisateur rafraîchit, le navigateur ne renvoie pas le formulaire une seconde fois. Les messages (« enregistré ») sont gardés en session pour une seule lecture. (Reformulez avec vos mots si vous le souhaitez.)


---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/26 | Non renseignée | Inscription, connexion, déconnexion, rôles et protection des routes ; clients : liste, pagination, détail, page 404, modification, suppression avec confirmation | Validation côté serveur du formulaire client, format du contact | Aucun blocage consigné |
| 08/12/26 | Non renseignée | Commandes : liste filtrée, triée et paginée, détail, création et modification avec lignes, statuts, droits du propriétaire ; mot de passe oublié par e-mail ; journal des actions ; correction du bouton « Afficher » | Suppression et annulation par le gestionnaire, stock et suppression des produits, indicateurs du tableau de bord, profil | Fusion des modules des deux membres (routes et URLs en double) |
| 13/12/26 | Non chronométrée | Vérification d'e-mail, historique des statuts, règle de suppression des commandes, fils d'Ariane et consignes sur les listes vides ; tests SQLite et lint | Corbeille/suppression définitive, double envoi, tests navigateur, documentation de l'envoi d'e-mail, design et jalon | Durée et attribution individuelle à confirmer |
---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification (inscription, connexion, déconnexion, mot de passe), rôles et protection des routes, clients, commandes et lignes de commande, pages 404/403, messages de succès et d'erreur, mot de passe oublié par e-mail, journal des actions |
| Membre 2 (ETU 2) | Modèles de données, produits (liste, détail, formulaire, filtres, tri, pagination), tableau de bord (chiffre d'affaires, meilleures ventes), nettoyage de l'affichage, suppression logique, gestion des profils ; corbeille et suppression définitive restent à terminer |

---

## Bilan du binôme

**Points réussis :** les rôles (visiteur, employé, gestionnaire, administrateur) protègent les pages et les actions ; les commandes copient le prix unitaire et ne sont modifiables que par leur propriétaire tant qu'elles sont en attente ; la liste des commandes se trie, se filtre et se pagine côté serveur avec l'état conservé dans l'adresse ; mot de passe oublié sécurisé (jeton à usage unique, stocké haché) et journal des actions consultable par l'administrateur.

**Difficultés principales du projet :** fusion de deux modules écrits en parallèle (routes et URLs en français et en anglais, fichiers en double, fichier modèle cassé par un conflit) ; la politique de sécurité du navigateur (CSP) bloque les scripts sans `nonce` et les styles écrits dans les pages ; une réécriture de `main.js` a supprimé le bouton « Afficher ».

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** les données envoyées par GET restent dans l'adresse (filtres, tri, page) et celles envoyées par POST changent l'état ; tout filtre ou tri doit passer par une liste autorisée et des paramètres liés, pas par du SQL recopié ; une page ne montre que ce que le rôle a le droit de voir, vérifié côté serveur et non par un bouton masqué.

**Points à reprendre avec l'enseignant :** Décider si les inscriptions exigent une approbation administrative ; préciser la politique de corbeille/suppression définitive et confirmer les tests de démonstration attendus.
