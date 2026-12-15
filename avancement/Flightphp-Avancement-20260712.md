# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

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

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 06/12/26 |
| 2 | Environnement installé | Terminé | 06/12/26 |
| 3 | Premier « Hello » avec Flight | Terminé | 06/12/26 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08/12/26 |
| 5 | Modèle de données et base SQLite | Terminé | 08/12/26 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/26 |
| 7 | Authentification et rôles | Terminé | 08/12/26 |
| 8 | Maquettes et retours visuels | Terminé | 08/12/26 |
| 9 | Jalon de fin de séance | Terminé | 08/12/26 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

| Tache | Responsable |
|---|---|
| Contexte et nom du projet choisis | ETU 2 |
|  Dépôt Git partagé créé, les deux membres y ont accès | ETU 2 |
| `.gitignore` en place (au minimum `vendor/`) | ETU 1 |


**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.6)
- [x] Composer installé (version : 2.7.1)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

…

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| **Chaussures** | | | | |
| Voir la liste des chaussures | oui | oui | oui | non |
| Voir la fiche des chaussures | oui | oui | oui | non |
| CRUD chaussures (Créer, Lire, Modifier, Supprimer) | non | oui | non | non |
| **Commandes** | | | | |
| Création de commande pour un client | non | oui | non | non |
| Validation d'une commande | non | oui | non | non |
| Voir la liste des commandes | non | oui | non | non |
| Voir la fiche d'une commande | non | oui | non | non |
| **Clients** | | | | |
| Voir la liste des clients | non | oui | oui | non |
| Voir la fiche d'un client | non | oui | oui | non |
| **Dashboard & Statistiques** | | | | |
| Voir le dashboard | non | non | oui | non |
| **Administration & Comptes** | | | | |
| Voir la liste des comptes | non | non | non | oui |
| Voir la fiche d'un compte | non | non | non | oui |
| Changer les droits pour un compte | non | non | non | oui |
| Voir les historiques des actions | non | non | non | oui |
| CRUD profil | non | non | non | oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Que désigne une route ? Comment traiter une
adresse inexistante ? | Une route associe une URL (et une méthode HTTP comme GET ou POST) à une action à exécuter, et pour traiter une adresse inexistante, il suffit de définir un gestionnaire d'erreur 404 (comme `Flight::map('notFound', ...)` en Flight PHP) afin de renvoyer une page ou une réponse JSON adaptée. | gemini |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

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


…

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 06/12/26 | 1h | mise en place environnement, initialisation flight, hello flight, conception maquette html | … | … |
| 07/12/26 | 4h | lecture cahier de charge, conception base,  intégration maquette, relier routes/pages, mise en place sqlite, schéma de migration et de seeds, connexion PDO | … | … |
| 08/12/26 | ajout du README.md de lancement | … | … | … |


---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
