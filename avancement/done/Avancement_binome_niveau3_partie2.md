# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** la vérification de l'adresse e-mail et l'historique des statuts de commande (partie 1, étapes 2 et 4) ne sont pas faits et sont des prérequis du scénario de démonstration ; la suppression logique (`deleted_at`), dont dépend la corbeille, n'existe pas encore ; les suppressions de produits ne sont pas journalisées et `ProductController::delete` contient des lignes erronées issues de la fusion ; les tests de sécurité n'ont pas été rejoués avec le vrai serveur Flight.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | … |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [ ] | … | … |
| Restauration d'un élément | [ ] | … | … |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | … | … |
| Restauration et suppression définitive écrites dans le journal | [ ] | … | … |
| Règle appliquée aux données liées lors d'une restauration | [ ] | … | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Proposition, à confirmer par le binôme : la suppression logique d'un client ou d'un produit ne supprime jamais ses commandes ; elle les laisse intactes et lisibles (le nom du client reste affiché avec la mention « supprimé »). Restaurer un client ne touche donc pas aux commandes. Un élément ne peut être supprimé définitivement que s'il n'a aucune commande liée ; sinon l'administrateur reçoit un message d'explication. Raison : une commande passée est un historique comptable et doit garder son client, ses lignes et ses prix.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Proposition, à confirmer : non dans ce projet. Un vidage automatique est une suppression définitive que personne ne décide, donc risque de perte de données et de désaccord avec le journal ; il demande aussi une tâche planifiée. Avantage d'un délai (par exemple 30 jours) : limiter la durée de conservation de données personnelles de clients. Choix simple : vidage manuel par l'administrateur, chaque suppression définitive écrite dans le journal.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [ ] | … | … |
| Alerte de commandes en retard | [ ] | … | … |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ] | … | … |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | … | … |
| Calcul des alertes réalisé côté base de données | [ ] | … | … |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : proposition : valeur fixe de 5 paires par variante, écrite dans `app/config/config.php` (une colonne par produit serait plus souple mais demande un champ de plus dans le formulaire). Non réalisé.
- Critère d'une commande en retard : proposition : une commande en statut `draft` depuis plus de 3 jours. Non réalisé.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Proposition (non exécutée) : variantes dont le stock est au seuil ou en dessous
-- (la condition sur deleted_at suppose que la suppression logique est en place)
SELECT p.id, m.label AS model, col.label AS color, p.size, p.stock
FROM product p
JOIN model m ON m.id = p.id_model
JOIN color col ON col.id = p.id_color
WHERE p.stock <= :threshold
  AND p.deleted_at IS NULL
ORDER BY p.stock ASC, m.label;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Proposition : un fichier PHP par langue (`app/lang/fr.php`, `app/lang/en.php`) qui renvoie un tableau `clé => texte`, et une fonction `t('clé')` utilisée dans les vues ; la langue choisie est lue dans la table `user_preference`. Raison : simple, sans bibliothèque, facile à relire à deux. Aujourd'hui les libellés sont écrits en dur, en anglais pour les produits, commandes et tableau de bord et en français pour les clients, la connexion et le journal ; ces textes devront d'abord être mis en clés.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Étape non réalisée. Méthode prévue : dans les outils du navigateur, onglet Réseau, choisir « Hors connexion », remplir puis envoyer le formulaire de commande, rétablir le réseau, cliquer sur « Réessayer » et vérifier qu'une seule commande existe. Aujourd'hui les formulaires sont envoyés par une requête normale (le navigateur affiche sa propre page d'erreur) ; seuls le tableau de bord et le catalogue utilisent `fetch`, sans gestion de l'erreur réseau ni détection `navigator.onLine`.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la connexion tombe après que le serveur a enregistré la commande mais avant que la réponse arrive, l'utilisateur croit à un échec et réessaie : le serveur reçoit deux fois la même demande et crée deux commandes.
Pour l'éviter, le formulaire contient une clé à usage unique générée à l'affichage ; le serveur la mémorise avec la commande et refuse (ou renvoie la commande existante) si la même clé revient.
Côté navigateur, on désactive aussi le bouton pendant l'envoi.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** pas de suppression logique ni de corbeille ; vérification de l'e-mail, historique des statuts, alertes, préférences et gestion de la perte de connexion non faits ; pas de protection contre le double envoi des formulaires ; pas de limite de tentatives de connexion ; le rôle reste en session jusqu'à la reconnexion ; mélange de français et d'anglais dans l'interface ; la recherche des produits n'a pas de délai de déclenchement ; le tableau de bord inclut les commandes annulées dans le chiffre d'affaires ; les routes n'ont été testées qu'avec un banc d'essai, pas avec Flight réel ; envoi d'e-mail seulement simulé (fichier `mail.log`) ; bug dans `ProductController::delete` à corriger ; `routes/journal.php` chargé deux fois.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 3, partie 1 : mot de passe oublié et journal | Claude (assistant IA) | Réinitialisation par e-mail (jeton à usage unique) et journal des actions réservé à l'administrateur | Scénarios joués sur SQLite (jeton expiré, déjà utilisé, limite de 3 demandes par heure, filtres et pagination du journal, échappement du HTML) | Configuration e-mail à adapter ; migration `database/migrate_level3.php` |
| Correction de bug | Claude (assistant IA) | Le bouton « Afficher » du mot de passe ne fonctionnait plus | Test du clic dans un navigateur | Fonction déplacée dans `forms.js`, chargé sur les pages d'authentification |
| Relecture du code | Claude (assistant IA) | Vérifier l'état réel du projet pour remplir ce suivi | Lecture des routes, contrôleurs et vues ; mesure du temps de la liste des commandes sur 100 000 lignes | Bug de `ProductController::delete` signalé |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA avait supposé que `main.js` garderait la fonction « Afficher le mot de passe » ; après la réécriture de `main.js`, le bouton ne marchait plus et `forms.js` n'était pas chargé. Repéré en testant la page de connexion à la main, puis en cherchant `pw__toggle` dans `main.js`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

À écrire par le binôme. Piste : on ne garde pas un secret en clair mais son empreinte (hachage), et un lien de réinitialisation est une clé temporaire qui ne sert qu'une fois.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | … | Relecture du code, mise à jour des suivis et du todo | Corbeille, suppression logique, alertes, préférences, perte de connexion, contrôle qualité | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Partie 2 non commencée ; à répartir : perte de connexion et préférences |
| Membre 2 (ETU 2) | Partie 2 non commencée ; à répartir : corbeille et alertes du tableau de bord (modules produits et tableau de bord) |

---

## Bilan final du projet

**Points réussis :** rôles et protection des routes, commandes avec prix copié et stock, mot de passe oublié, journal des actions, tri et filtres côté serveur (liste des commandes testée sur 100 000 lignes : 90 à 160 ms).

**Difficultés principales du projet :** fusion des modules de deux personnes (routes et URLs en double, conflits), politique de sécurité du navigateur (CSP), interface mêlant français et anglais, outils de test limités.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route associe une méthode et une adresse à une action ; GET garde l'état dans l'adresse, POST change l'état et se protège par un jeton CSRF ; les requêtes préparées évitent l'injection SQL ; le contrôle des droits se fait côté serveur.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** à écrire par le binôme. Piste : au niveau 1 le code de l'IA était fusionné tel quel ; ensuite chaque code a été relu et testé, et des erreurs de l'IA (suppositions sur des fichiers qu'elle ne voyait plus) ont été repérées.

**Points à reprendre avec l'enseignant :** règle des données liées, vidage de la corbeille, annulation par le gestionnaire, envoi réel d'e-mail.
