# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Les suppressions définitives et la corbeille ne sont pas encore implémentées. Les actions de suppression logique sont disponibles et la suppression d'une commande est limitée aux commandes annulées.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 10/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 13/12/2026 |
| 3 | Journal des actions sensibles | En cours | Suppression définitive à faire |
| 4 | Historique des changements de statut des commandes | Terminé | 13/12/2026 |
| 5 | Tests de sécurité de la partie 1 | En cours | À terminer |
| 6 | Jalon de la partie 1 | En cours | À terminer |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | ETU 1 | 08/12/2026 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | ETU 1 | 08/12/2026 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | ETU 1 | 08/12/2026 |
| Page de saisie du nouveau mot de passe | [X] | ETU 1 | 08/12/2026 |
| Jeton à usage unique, invalidé après emploi | [x] | ETU 1 | 08/12/2026 |
| Message identique que le compte existe ou non | [x] | ETU 1 | 11/12/2026 |
| Limite du nombre de demandes par adresse ou par période | [x] | ETU 1 | 11/12/2026 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 
    - 60 minutes. La durée limite la période pendant laquelle un lien de réinitialisation volé ou exposé peut être utilisé.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 ; la base ne contient pas le jeton utilisable. Le jeton initial est aléatoire.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : 
    - on a utilisé un envoi simulé lisible dans un log (app/log/mail.log)

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton doit expirer et ne servir qu'une fois pour éviter qu'il ne soit réutiliser et voler.
Cela permet aussi d'éviter les doublons d'envoie de requête, ainsi un lien de confirmation ou une action ponctuelle ne s'exécute qu'une seule fois, même en cas de double-clic ou de renvoi accidente.
Cela est aussi fait pour réduire le temps d'exposition en cas de vol : si un jeton est exposé (fuite de logs, XSS, appareil compromis), il ne reste valable que pendant un temps limité.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 13/12/2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | 13/12/2026 | ETU 1 |
| Renvoi possible du lien | [x] | 13/12/2026 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 13/12/2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 13/12/2026 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 13/12/2026 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La connexion et l'accès aux espaces privés sont refusés tant que l'adresse n'est pas vérifiée. Le catalogue public reste accessible. Les liens de vérification expirent après 24 heures et ne peuvent être utilisés qu'une fois ; lors d'un changement d'adresse, l'ancienne reste active jusqu'à confirmation de la nouvelle.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | ETU 1 | 08/12/2026 |
| Connexions échouées enregistrées | [x] | ETU 1 | 08/12/2026 |
| Suppressions (logiques et définitives) enregistrées | [ ] | À faire : suppression définitive | À confirmer par le binôme |
| Changements de rôle enregistrés | [x] | 13/12/2026 (vérifié) | À confirmer par le binôme |
| Écran `/admin/journal` réservé à l'administrateur | [x] | ETU 1 | 08/12/2026 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | ETU 1 | 11/12/2026 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | ETU 1 | 08/12/2026 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion, déconnexion et échec de connexion | Tracer les accès et aider à repérer des tentatives anormales. |
| Mot de passe réinitialisé ou changement de mot de passe | Tracer les changements sensibles sans enregistrer le mot de passe ni le jeton. |
| Changement de rôle / permissions | Savoir qui a modifié les droits d'un compte. |
| Suppression logique d'un client, produit, compte ou commande | Conserver une trace des suppressions effectuées. |
| Demande, envoi ou vérification d'e-mail | Tracer l'émission et la validation sans écrire le jeton dans le journal. |

Les suppressions logiques sont journalisées. La suppression définitive n'est pas encore implémentée, donc elle ne peut pas encore être journalisée.
---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 13/12/2026 | À confirmer par le binôme |
| Enregistrement automatique à chaque changement de statut | [x] | 13/12/2026 | À confirmer par le binôme |
| Affichage chronologique dans le détail d'une commande | [x] | 13/12/2026 | À confirmer par le binôme |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 13/12/2026 | À confirmer par le binôme |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `draft` | `validated` | Employé propriétaire de la commande |
| `draft` | `cancelled` | Gestionnaire |

Les transitions ne s'appliquent qu'aux commandes `draft`. La route employé n'accepte que `validated` et vérifie le propriétaire ; la route de gestionnaire est protégée par rôle et ne propose que l'annulation. Le statut `delivered` existe dans le schéma, mais aucune transition vers celui-ci n'est actuellement proposée.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé (test SQLite consigné dans le suivi existant) |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé (test SQLite consigné dans le suivi existant) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Réponse générique prévue par le contrôleur ; test consigné dans le suivi existant |
| Plusieurs demandes rapprochées | Limite appliquée | Limite de 3 par heure par compte ; test consigné dans le suivi existant |
| Accès au journal avec un compte non administrateur | Refus (403) | Route protégée par `RoleMiddleware`; test HTTP à rejouer pour consigner le résultat observé |
| Changement de statut non autorisé par un utilisateur | Refus | Test SQLite : un autre propriétaire est refusé ; contrôles de rôle et de statut dans le contrôleur et les routes |

**Autres tests réalisés :** le 13/12/2026, tests SQLite du schéma et des jetons de vérification d'e-mail (validité, expiration, usage unique), migration rejouée deux fois, enregistrement et affichage de l'historique, transitions de commande, restauration du stock lors d'une annulation et refus de suppression logique d'une commande non annulée. Syntaxe PHP vérifiée. Ces tests ne remplacent pas une démonstration complète dans le navigateur.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/anjwer/converse/commit/158d3c1c6752c02084f13e611be3c3ad14de1935**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 3 : vérification d'e-mail et historique des statuts | Copilot (assistant de codage) | Implémentation de la vérification d'e-mail, de l'historique des statuts, et corrections de règles de suppression et d'interface | Lint PHP et tests SQLite ciblés : migrations, jetons, statuts, historique et stock | Code adapté au schéma SQLite et aux routes/rôles du projet ; tests complets dans le navigateur à faire |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Au niveau 1, une réécriture de `main.js` avait supprimé le comportement du bouton « Afficher » et `forms.js` n'était pas chargé par `modal.php`. Le test manuel du bouton et la recherche de `pw__toggle` dans `main.js` ont révélé le problème ; le comportement a ensuite été placé dans `forms.js`, chargé pour les pages d'authentification.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| Séances précédentes | Durée à renseigner | Voir les séances des 07/12 et 08/12 dans le suivi niveau 2 | Tests manuels et finalisation du jalon | Durées et dates exactes à confirmer |
| 13/12/2026 | Non chronométrée | Vérifications SQLite/PHP et mise à jour des deux suivis ; validation des règles de transition et de suppression | Tests HTTP dans le navigateur, configuration e-mail dans le README, suppression définitive/corbeille | Durée et personne(s) ayant réalisé chaque étape à confirmer |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification, rôles, clients et commandes ; mot de passe oublié et journal des actions (à confirmer par le binôme) |
| Membre 2 (ETU 2) | Modèles de données, produits, tableau de bord, profil et suppression logique (à confirmer par le binôme) |

---

## Bilan de la partie 1

**Points réussis :** Les mots de passe et jetons sont traités sans être enregistrés en clair ; les rôles limitent l'accès aux routes ; les changements de statut sont contrôlés et historisés ; l'adresse e-mail doit être vérifiée avant la connexion.

**Difficultés principales :** Fusion des modules, alignement des routes et du schéma, et vérification des comportements nécessitant une navigation réelle dans le navigateur.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un lien de réinitialisation ou de vérification doit être aléatoire, stocké sous forme hachée, limité dans le temps et invalidé après usage ; les contrôles d'accès doivent être faits côté serveur. À valider avec les mots du binôme.

**Points à reprendre avec l'enseignant :** Politique de suppression définitive et de corbeille ; validation des tests de sécurité et du parcours de démonstration.
