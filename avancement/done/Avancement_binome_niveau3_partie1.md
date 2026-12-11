# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | nampoinafandresena |
| ETU 1 (numéro étudiant du membre 1) | 4017 |
| Membre 2 (user git) | anjwer |
| ETU 2 (numéro étudiant du membre 2) | 4025 |
| Contexte choisi (gargote, papeterie, autre) | vente de chaussures |
| Nom du projet | converse |
| Adresse du dépôt Git | https://github.com/anjwer/converse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** (1) la suppression logique (`deleted_at`) n'existe pas encore : les suppressions sont définitives ; (2) le tableau de bord et les retours à l'utilisateur sont en place, mais le profil personnel (modifier son nom et son e-mail) n'existe pas : seul l'administrateur modifie les comptes ; (3) `ProductController::delete` contient deux lignes restées après la fusion (variables `$product` et `$modelId` inexistantes) et la création, la modification et la suppression d'un produit ne sont pas écrites dans le journal ; (4) `routes.php` charge `routes/journal.php` deux fois ; (5) le `README`, `schema.sql` et `seed.sql` sont à relire avec la migration `level3.sql` (tables `password_reset` et `action_log`).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 08/12/2026 |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | En cours | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 08/12/2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 08/12/2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 08/12/2026 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 08/12/2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 08/12/2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 08/12/2026 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 08/12/2026 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix :
    - La durée du jeton est de 60 minutes : assez long pour ouvrir sa messagerie et cliquer, assez court pour limiter le temps pendant lequel un lien volé reste utilisable.
    - Une limite de 3 demandes par heure et par compte empêche d'inonder la boîte d'un utilisateur ou de tester des adresses en boucle.
- Jeton stocké en clair ou haché, avec la raison : haché (SHA-256). Le jeton envoyé par e-mail fait 256 bits aléatoires ; seule son empreinte est écrite dans la table `password_reset`. Si la base fuit, l'attaquant ne peut pas reconstituer le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) :
    - on a utilisé un envoi simulé lisible dans un log (`app/log/mail.log`) ; le pilote est réglable (`log`, `mail`, `phpmailer`) dans `app/config/config.php`.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton doit expirer et ne servir qu'une fois pour éviter qu'il ne soit réutilisé ou volé.
Cela évite aussi les doublons de requête : une action ponctuelle ne s'exécute qu'une seule fois, même en cas de double clic ou de renvoi accidentel.
Cela réduit aussi le temps d'exposition en cas de vol : si un jeton est exposé (fuite de logs, XSS, appareil compromis), il ne reste valable que pendant un temps limité.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | … | … |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Étape non réalisée. Règle proposée : tant que l'adresse n'est pas vérifiée, le compte peut se connecter et consulter les listes (produits, clients, commandes) mais ne peut ni créer ni modifier une commande, un client ou un produit. Raison : une adresse fausse ou volée ne doit pas permettre d'agir, mais l'utilisateur doit pouvoir se connecter pour demander un nouveau lien. À confirmer par le binôme.

Plan technique : colonne `email_verified_at`, table de jetons réutilisant le mécanisme de `password_reset` (jeton haché, 24 h, usage unique), e-mail envoyé par `Mailer`, adresse en attente (`pending_email`) conservée à part jusqu'au clic.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma (`action_log`) | [x] | 08/12/2026 | ETU 1 |
| Connexions échouées enregistrées | [x] | 08/12/2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU 1 |
| Écran `/journal` réservé à l'administrateur | [x] | 08/12/2026 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 08/12/2026 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 08/12/2026 | ETU 1 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `auth.login`, `auth.logout` | avoir une trace des connexions et déconnexions des utilisateurs |
| `auth.login_failed` | repérer les tentatives sur un compte (mots de passe devinés) ; l'e-mail saisi est noté, jamais le mot de passe |
| `auth.register` | savoir quand et quel compte a été créé |
| `auth.password_change` | changement volontaire de mot de passe : action sensible sur un compte |
| `auth.password_reset_request`, `auth.password_reset_throttled`, `auth.password_reset_mail_failed` | voir les demandes de réinitialisation, les abus bloqués par la limite et les envois échoués ; le jeton n'est jamais écrit |
| `auth.password_reset` | mot de passe réinitialisé par le lien : prise de contrôle possible du compte |
| `profile.create`, `profile.update`, `profile.role_update`, `profile.delete` | gestion des comptes par l'administrateur, en particulier les changements de rôle (droits) |
| `customer.create`, `customer.update`, `customer.delete` | modification et suppression de données clients |
| `product.create`, `product.update` | prévus dans le code mais **pas écrits** (voir remarque ci-dessous) |
| `order.create`, `order.update`, `order.validated`, `order.cancelled` | suivre qui a créé, modifié, validé ou annulé une commande |

**Remarque :** les suppressions de clients et de comptes sont journalisées, mais la suppression d'un produit ne l'est pas et la suppression logique n'existe pas encore ; la case « Suppressions » reste donc non cochée.

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 08/12/2026 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `draft` | `validated`, `cancelled` | employé propriétaire de la commande (à étendre au gestionnaire pour l'annulation si le binôme le décide) |
| `validated` | aucun (état final dans la version actuelle) | — |
| `cancelled` | aucun (état final) | — |

Le contrôle est fait dans `Orders::updateStatus` : `UPDATE … WHERE id = ? AND id_user = ? AND status = 'draft'`, avec le nouveau statut limité à `validated` ou `cancelled`. L'annulation remet le stock et écrit un mouvement de stock.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé (réponse 400) avec « Ce lien est invalide ou a expiré. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé après la première utilisation ; l'ancien mot de passe ne marche plus, le nouveau marche |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message ; aucun e-mail envoyé ; trace dans le journal |
| Plusieurs demandes rapprochées | Limite appliquée | À partir de la 4e demande en une heure : plus d'e-mail, même message affiché, ligne `auth.password_reset_throttled` dans le journal |
| Accès au journal avec un compte non administrateur | Refus (403) | Employé : 403 ; visiteur : redirigé vers `/connexion` |
| Changement de statut non autorisé par un utilisateur | Refus | Règle présente côté serveur (propriétaire, statut `draft`, nouveau statut limité à deux valeurs) ; test dans le navigateur à rejouer : valider la commande d'un autre utilisateur, puis revalider une commande déjà validée |

**Autres tests réalisés :** envoi sans jeton CSRF refusé ; mot de passe trop court ou confirmation différente : le lien reste valable ; compte désactivé : aucun e-mail ; seule l'empreinte du jeton est en base ; filtres du journal (action, utilisateur, dates, caractères `%` et `_` pris au sens littéral, date invalide ignorée) ; pagination (20 par page, numéro de page borné) ; HTML échappé dans le journal ; une panne d'écriture du journal ne bloque pas la connexion ; un saut de ligne dans l'objet d'un e-mail est neutralisé. Ces scénarios ont été joués sur une base SQLite de test avec un banc d'essai écrit à la main, **sans serveur Flight réel** ni envoi SMTP réel : à rejouer dans le navigateur avant la démonstration.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 : mot de passe oublié | Claude (assistant IA) | Réinitialisation par e-mail : jeton aléatoire haché, 60 min, usage unique, limite de 3 demandes par heure, même message dans tous les cas | Scénarios joués sur SQLite (jeton expiré, déjà utilisé, adresse inconnue, compte inactif, limite) ; lecture de `app/log/mail.log` | Configuration e-mail à adapter ; migration `database/migrate_level3.php` appliquée |
| 3 : journal | Claude (assistant IA) | Table `action_log`, fonction `Audit::log`, écran `/journal` réservé à l'administrateur avec filtres et pagination | Scénarios joués (403 pour l'employé, filtres, pagination, échappement, panne du journal) | Appels `Audit::log` ajoutés dans les contrôleurs des deux membres |
| Correction de bug | Claude (assistant IA) | Le bouton « Afficher » du mot de passe ne fonctionnait plus | Test du clic dans un navigateur : le champ passe en clair puis revient | Fonction déplacée dans `forms.js`, chargé sur les pages d'authentification |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour le niveau 1, l'IA avait écrit un fichier `forms.js` en supposant que l'affichage du mot de passe resterait géré par `main.js`. Après la réécriture de `main.js` par l'autre membre, cette fonction avait disparu et le bouton « Afficher » ne marchait plus ; de plus `modal.php` ne chargeait jamais `forms.js` (condition `$page === 'form'` jamais vraie). On l'a repéré en testant la page de connexion à la main, puis en cherchant `pw__toggle` dans `main.js` (aucun résultat).

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | … | Mot de passe oublié par e-mail (jeton haché, 60 min, limite de 3 par heure), table `action_log`, écran `/journal`, correction du bouton « Afficher » | Vérification de l'e-mail, historique des statuts, journalisation des suppressions | Fusion des modules des deux membres |
| 11/12/2026 | … | Relecture du code et mise à jour du suivi | Vérification de l'e-mail, historique des statuts, suppression logique, correction de `ProductController::delete` | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Mot de passe oublié (page de demande, jeton, e-mail simulé, nouvelle saisie, limite), journal des actions (table, écran, filtres), contrôle des transitions de statut des commandes |
| Membre 2 (ETU 2) | À confirmer : intégration du journal dans les écrans produits et comptes (`profile.*`), schéma et seed |

---

## Bilan de la partie 1

**Points réussis :** mot de passe oublié complet et sûr (jeton haché, expirant, à usage unique, sans révéler si le compte existe) ; journal consultable par l'administrateur, avec filtres et pagination, sans donnée sensible.

**Difficultés principales :** fusion de deux modules écrits en parallèle ; politique de sécurité du navigateur (CSP) qui bloque les scripts sans `nonce` ; impossibilité d'installer Flight dans l'environnement de test, donc routes non testées avec le vrai serveur.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** à écrire par le binôme. Piste : on ne stocke jamais un secret en clair (mot de passe, jeton) ; on stocke son empreinte, et on répond de la même façon quand le compte existe ou non pour ne rien révéler à un attaquant.

**Points à reprendre avec l'enseignant :** vérification de l'e-mail à faire ; envoi réel d'e-mail (SMTP) non testé ; règle d'annulation par le gestionnaire.
