# TODO — TP Webservices REST avec versions (FlightPHP)

petit pois 2

**Binôme : N et A**

## Répartition générale

- **N :** Modèle partagé, API v1 et adaptation du modèle pour la v2.
- **A :** Tests de non-régression, API v2, middleware, documentation.
- **N + A :** Intégration, tests finaux et livraison.

---

## Phase 0 — Préparation commune

**Responsables : N + A**

- [x] Vérifier que l'application actuelle fonctionne.
- [x] Vérifier les pages HTML existantes.
- [x] Créer la branche `etape-1-webservice`.
- [x] Créer le tag `v0`.
- [x] Vérifier le fonctionnement de SQLite.
- [x] Vérifier que FlightPHP démarre correctement.

## Phase 1 — Extraction du modèle

**Responsable : N**

- [x] Créer `models/Orders.php`.
- [x] Implémenter `lister()`.
- [x] Implémenter `trouver($id)`.
- [x] Implémenter `creer($data)`.
- [x] Implémenter `modifier($id, $data)`.
- [x] Implémenter `supprimer($id)`.
- [x] Utiliser des requêtes préparées.
- [x] Modifier les routes web pour utiliser le modèle.
- [x] Vérifier que les pages HTML fonctionnent toujours.
- [x] Vérifier qu'aucun SQL ne reste dans les routes et les vues.

**Commit :** `refactor: extraction du modèle Commande`

## Phase 2 — Première API v1 (GET)

**Responsable : N**

- [x] Créer `api/routes.php`.
- [x] Charger les routes API depuis `index.php` (via `routes.php`).
- [x] Créer `api/v1/CommandeControllerV1.php` (→ `OrdersControllerV1.php`).
- [x] Ajouter `GET /api/v1/orders`.
- [x] Ajouter `GET /api/v1/orders/@id`.
- [x] Implémenter la méthode `index()` (→ `lister()`).
- [x] Implémenter la méthode `show()` (→ `lire()`).
- [x] Vérifier le format JSON.
- [x] Vérifier le code HTTP 200.

**Commit :** `feat(api): GET /api/v1/commandes`

## Phase 3 — Gestion des erreurs HTTP

**Responsable : N**

- [x] Gérer les commandes inexistantes avec le code 404.
- [x] Créer `api/Reponse.php`.
- [x] Implémenter `Reponse::ok()`.
- [x] Implémenter `Reponse::erreur()`.
- [x] Adapter le gestionnaire `notFound` pour les routes `/api`.
- [x] Vérifier que les erreurs API renvoient du JSON.
- [x] Tester une commande inexistante.
- [x] Tester une route API inexistante.

**Commit :** `feat(api): réponses d'erreur JSON`

## Phase 4 — Écriture des données (POST, PUT, DELETE)

**Responsable : N**

- [ ] Ajouter `POST /api/v1/commandes`.
- [ ] Ajouter `PUT /api/v1/commandes/@id`.
- [ ] Ajouter `DELETE /api/v1/commandes/@id`.
- [ ] Lire le corps JSON des requêtes.
- [ ] Vérifier la validité du JSON reçu.
- [ ] Implémenter la création avec le code 201.
- [ ] Ajouter l'en-tête `Location` après création.
- [ ] Implémenter la modification avec le code 200.
- [ ] Vérifier l'existence avant modification.
- [ ] Implémenter la suppression avec le code 204.
- [ ] Vérifier l'existence avant suppression.
- [ ] Tester les trois opérations avec curl.
- [ ] Vérifier que les changements apparaissent dans les pages HTML.

**Commit :** `feat(api): création, modification, suppression`

## Phase 5 — Validation commune

**Responsable : N**

- [ ] Ajouter `CommandeModel::valider()`.
- [ ] Vérifier que le client est obligatoire.
- [ ] Vérifier que le montant est un entier positif ou nul.
- [ ] Vérifier que le statut appartient à la liste autorisée.
- [ ] Vérifier le format de la date `AAAA-MM-JJ`.
- [ ] Utiliser la validation dans POST.
- [ ] Utiliser la validation dans PUT.
- [ ] Utiliser la même validation dans le formulaire web.
- [ ] Vérifier les erreurs de validation.
- [ ] Vérifier le format d'erreur v1.

**Commit :** `feat(api): validation partagée`

## Phase 6 — Comprendre le versionnement

**Responsables : N + A**

- [ ] Lire les différences entre changements compatibles et cassants.
- [ ] Classer les six changements proposés dans le sujet.
- [ ] Justifier chaque réponse dans `Suivi-TP-Webservice.md`.
- [ ] Comprendre les stratégies de versionnement.
- [ ] Retenir le versionnement par URL.

## Phase 7 — Préparation des tests de non-régression

**Responsable : A**

- [ ] Créer le dossier `tests/`.
- [ ] Créer `tests/v1.sh`.
- [ ] Ajouter au moins six appels curl.
- [ ] Tester la liste des commandes.
- [ ] Tester la lecture d'une commande.
- [ ] Tester une commande inexistante (404).
- [ ] Tester la création.
- [ ] Tester la modification.
- [ ] Tester une erreur de validation.
- [ ] Enregistrer les réponses de référence.
- [ ] Rendre le script exécutable avec `chmod +x tests/v1.sh`.

**Attention :** effectuer cette étape avant les modifications du modèle pour la v2.

## Phase 8 — Préparation du modèle pour la v2

**Responsable : N**

- [ ] Modifier `CommandeModel::lister()` avec des paramètres facultatifs.
- [ ] Ajouter le filtre par statut.
- [ ] Ajouter la pagination avec LIMIT et OFFSET.
- [ ] Ajouter `CommandeModel::compter()`.
- [ ] Vérifier que les anciens appels sans paramètres fonctionnent.
- [ ] Utiliser des requêtes préparées pour les filtres.
- [ ] Vérifier que la v1 fonctionne toujours.
- [ ] Exécuter `tests/v1.sh`.
- [ ] Comparer les réponses avec les fichiers de référence.

**Commit :** inclus dans `feat(api): version 2`

## Phase 9 — Développement de la version 2

**Responsable : A**

- [ ] Créer `api/v1/CommandePresenterV1.php`.
- [ ] Créer `api/v2/CommandePresenterV2.php`.
- [ ] Implémenter le présentateur v1 sans modifier son format.
- [ ] Transformer `date_cmd` en `date_commande` dans la v2.
- [ ] Transformer `montant` en objet `{valeur, devise}`.
- [ ] Créer `api/v2/CommandeControllerV2.php`.
- [ ] Ajouter le groupe de routes `/api/v2`.
- [ ] Implémenter `GET /api/v2/commandes`.
- [ ] Implémenter `GET /api/v2/commandes/@id`.
- [ ] Implémenter `POST /api/v2/commandes`.
- [ ] Implémenter `PUT /api/v2/commandes/@id`.
- [ ] Implémenter `DELETE /api/v2/commandes/@id`.
- [ ] Ajouter la pagination `?page=1&limite=10`.
- [ ] Ajouter le filtre `?statut=payee`.
- [ ] Ajouter les métadonnées `meta`.
- [ ] Implémenter le nouveau format d'erreur v2.
- [ ] Vérifier les six changements imposés par le sujet.

**Commit :** `feat(api): version 2`

## Phase 10 — Dépréciation de la v1

**Responsable : A**

- [ ] Créer `api/DeprecationMiddleware.php`.
- [ ] Ajouter l'en-tête `Deprecation: true`.
- [ ] Ajouter l'en-tête `Sunset`.
- [ ] Ajouter l'en-tête `Link`.
- [ ] Appliquer le middleware uniquement au groupe `/api/v1`.
- [ ] Vérifier que la v2 ne possède pas ces en-têtes.
- [ ] Vérifier que `/api/v9/commandes` renvoie 404 en JSON.
- [ ] Relancer les tests v1.
- [ ] Comparer uniquement les corps JSON après l'ajout des en-têtes.

**Commit :** `feat(api): dépréciation de la v1`

## Phase 11 — Documentation

**Responsable : A**

- [ ] Créer `docs/API.md`.
- [ ] Documenter les routes v1.
- [ ] Documenter les routes v2.
- [ ] Indiquer les verbes HTTP.
- [ ] Indiquer les codes de retour.
- [ ] Ajouter un exemple curl pour chaque route.
- [ ] Ajouter les exemples de réponses JSON.
- [ ] Ajouter le tableau comparatif v1/v2.
- [ ] Documenter la date de dépréciation.
- [ ] Documenter la date de retrait (Sunset).
- [ ] Ajouter un guide de migration v1 vers v2 (5 lignes maximum).
- [ ] Vérifier que la documentation suffit à un développeur externe.

**Commit :** `docs(api): documentation des endpoints`

## Phase 12 — Tests finaux et intégration

**Responsables : N + A**

- [ ] Créer `tests/v2.sh`.
- [ ] Tester toutes les routes v2.
- [ ] Tester la pagination.
- [ ] Tester le filtre par statut.
- [ ] Tester les formats JSON.
- [ ] Tester les erreurs de validation v2.
- [ ] Relancer `tests/v1.sh`.
- [ ] Vérifier que le comportement v1 est inchangé.
- [ ] Vérifier que les pages HTML fonctionnent toujours.
- [ ] Vérifier que les deux versions utilisent le même modèle.
- [ ] Vérifier les en-têtes de dépréciation.
- [ ] Corriger les éventuels conflits Git.
- [ ] Vérifier l'ensemble de l'arborescence du projet.

## Phase 13 — Livraison

**Responsables : N + A**

- [ ] Vérifier tous les commits.
- [ ] Vérifier la branche `etape-1-webservice`.
- [ ] Compléter `Suivi-TP-Webservice.md`.
- [ ] Noter l'utilisation de l'IA dans le fichier de suivi.
- [ ] Vérifier la présence de `docs/API.md`.
- [ ] Vérifier la présence de `tests/v1.sh`.
- [ ] Vérifier la présence de `tests/v2.sh`.
- [ ] Vérifier que tous les livrables sont commités.
- [ ] Créer le tag final `v1.0-api`.
- [ ] Vérifier le dépôt Git final.

---

## Répartition récapitulative

| Travail                           | Responsable |
| --------------------------------- | ----------- |
| Préparation Git                   | N + A       |
| Extraction du modèle              | N           |
| API v1 complète                   | N           |
| Validation commune                | N           |
| Classification compatible/cassant | N + A       |
| Tests de non-régression v1        | A           |
| Adaptation du modèle v2           | N           |
| Présentateurs v1/v2               | A           |
| Contrôleur et routes v2           | A           |
| Pagination et filtres             | N + A       |
| Dépréciation v1                   | A           |
| Documentation API                 | A           |
| Tests finaux                      | N + A       |
| Livraison                         | N + A       |

**Règle de collaboration :** chaque membre est responsable de ses fichiers et de ses commits. Les modifications du modèle, des routes communes et les intégrations doivent être discutées avant d'être fusionnées.

**Objectif final :** une application avec des pages HTML, une API v1 toujours compatible et une API v2 améliorée, le tout utilisant un seul modèle partagé.
