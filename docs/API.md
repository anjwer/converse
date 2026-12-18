# Documentation API — Commandes (v1 & v2)

Base URL locale : `http://localhost:8000`  
Format d'échange : `application/json` (UTF-8)  
Stockage : SQLite via les modèles partagés `Orders` et `OrderLine` (FlightPHP).

## Cycle de vie et dépréciation (v1)

- **Statut de la v1 (`/api/v1`) :** Dépréciée.
- **Date de dépréciation :** Active depuis la mise en place du `DeprecationMiddleware` (en-tête `Deprecation: true`).
- **Date de retrait (Sunset) :** `Wed, 30 Jun 2027 23:59:59 GMT` (`Sunset: Wed, 30 Jun 2027 23:59:59 GMT`).
- **Lien successeur :** `Link: </api/v2/orders>; rel="successor-version"`.
- **Statut de la v2 (`/api/v2`) :** Active, sans en-têtes de dépréciation.
- **Version inexistante (`/api/v9/orders`) :** Retourne `404` en JSON (`{"erreur":"Route not found"}`).

---

## Tableau comparatif v1 / v2

| Critère | API v1 (`/api/v1/orders`) | API v2 (`/api/v2/orders`) |
| --- | --- | --- |
| En-têtes dépréciation | Oui (`Deprecation`, `Sunset`, `Link`) | Non |
| Enveloppe liste (`GET`) | Tableau JSON direct `[...]` | Objet `{ "data": [...], "meta": { "page", "limite", "total" } }` |
| Champ date | `date_order` | `date_commande` |
| Montant | Absent de l'objet `Orders` brut | `{ "valeur": 45000, "devise": "MGA" }` (calculé depuis `OrderLine` : `SUM(quantity * unit_price)`) |
| Pagination & filtre | Non standardisés | `?page=`, `?limite=`, `?status=` |
| Format d'erreur | Chaîne simple `{ "erreur": "..." }` | Objet `{ "erreur": { "code", "message", "champs" } }` |

---

## Routes API v1 (dépréciée)

Toutes les réponses `/api/v1/*` incluent `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2/orders>; rel="successor-version"`.

### `GET /api/v1/orders`
Liste toutes les commandes.
- **Codes :** `200`
- **Exemple :**
  ```bash
  curl -i -s http://localhost:8000/api/v1/orders
  ```
- **Réponse (`200`) :**
  ```json
  [
    {
      "id": 1,
      "id_customer": 2,
      "id_user": 3,
      "date_order": "2026-12-15 07:06:12",
      "status": "validated",
      "deleted_at": null
    }
  ]
  ```

### `GET /api/v1/orders/{id}`
Récupère une commande par identifiant.
- **Codes :** `200`, `404`
- **Exemple :**
  ```bash
  curl -i -s http://localhost:8000/api/v1/orders/1
  ```
- **Réponse (`200`) :**
  ```json
  {
    "id": 1,
    "id_customer": 2,
    "id_user": 3,
    "date_order": "2026-12-15 07:06:12",
    "status": "validated",
    "deleted_at": null
  }
  ```

### `POST /api/v1/orders`
Crée une commande.
- **Codes :** `201`, `400`
- **Exemple :**
  ```bash
  curl -i -s -X POST http://localhost:8000/api/v1/orders \
    -H "Content-Type: application/json" \
    -d '{"id_customer":2,"id_user":3,"items":[{"id_product":1,"quantity":1,"unit_price":45000}]}'
  ```
- **Réponse (`201`) :**
  ```json
  {
    "id": 2,
    "id_customer": 2,
    "id_user": 3,
    "date_order": "2026-12-18 06:52:00",
    "status": "pending",
    "deleted_at": null
  }
  ```

### `PUT /api/v1/orders/{id}`
Met à jour une commande existante.
- **Codes :** `200`, `400`, `404`
- **Exemple :**
  ```bash
  curl -i -s -X PUT http://localhost:8000/api/v1/orders/1 \
    -H "Content-Type: application/json" \
    -d '{"id_customer":2,"id_user":3,"items":[{"id_product":1,"quantity":2,"unit_price":45000}]}'
  ```
- **Réponse (`404`) :**
  ```json
  {
    "erreur": "Commande introuvable"
  }
  ```

### `DELETE /api/v1/orders/{id}`
Supprime une commande (selon règles métier v1, ex. statut annulé).
- **Codes :** `200` / `204`, `400`, `404`
- **Exemple :**
  ```bash
  curl -i -s -X DELETE http://localhost:8000/api/v1/orders/1
  ```
- **Réponse (`400`) :**
  ```json
  {
    "erreur": "Suppression impossible"
  }
  ```

---

## Routes API v2

### `GET /api/v2/orders`
Liste paginée et filtrable (`?page=1&limite=10&status=validated`).
- **Codes :** `200`, `400`
- **Exemple :**
  ```bash
  curl -i -s "http://localhost:8000/api/v2/orders?page=1&limite=10&status=validated"
  ```
- **Réponse (`200`) :**
  ```json
  {
    "data": [
      {
        "id": 1,
        "id_customer": 2,
        "id_user": 3,
        "status": "validated",
        "date_commande": "2026-12-15 07:06:12",
        "montant": {
          "valeur": 45000,
          "devise": "MGA"
        },
        "deleted_at": null
      }
    ],
    "meta": {
      "page": 1,
      "limite": 10,
      "total": 1
    }
  }
  ```

### `GET /api/v2/orders/{id}`
Récupère une commande formatée v2.
- **Codes :** `200`, `404`
- **Exemple :**
  ```bash
  curl -i -s http://localhost:8000/api/v2/orders/1
  ```
- **Réponse (`200`) :**
  ```json
  {
    "data": {
      "id": 1,
      "id_customer": 2,
      "id_user": 3,
      "status": "validated",
      "date_commande": "2026-12-15 07:06:12",
      "montant": {
        "valeur": 45000,
        "devise": "MGA"
      },
      "deleted_at": null
    }
  }
  ```
- **Réponse (`404`) :**
  ```json
  {
    "erreur": {
      "code": "NOT_FOUND",
      "message": "Commande introuvable",
      "champs": {}
    }
  }
  ```

### `POST /api/v2/orders`
Crée une commande et retourne l'en-tête `Location`.
- **Codes :** `201`, `400`
- **Exemple :**
  ```bash
  curl -i -s -X POST http://localhost:8000/api/v2/orders \
    -H "Content-Type: application/json" \
    -d '{"id_customer":2,"id_user":3,"items":[{"id_product":1,"quantity":1,"unit_price":45000}]}'
  ```
- **Réponse (`400`) :**
  ```json
  {
    "erreur": {
      "code": "VALIDATION_ERROR",
      "message": "Données invalides",
      "champs": {
        "id_customer": "Requis"
      }
    }
  }
  ```

### `PUT /api/v2/orders/{id}`
Modifie une commande existante.
- **Codes :** `200`, `400`, `404`
- **Exemple :**
  ```bash
  curl -i -s -X PUT http://localhost:8000/api/v2/orders/1 \
    -H "Content-Type: application/json" \
    -d '{"id_customer":2,"id_user":3,"items":[{"id_product":1,"quantity":2,"unit_price":45000}]}'
  ```
- **Réponse (`200`) :**
  ```json
  {
    "data": {
      "id": 1,
      "id_customer": 2,
      "id_user": 3,
      "status": "validated",
      "date_commande": "2026-12-15 07:06:12",
      "montant": {
        "valeur": 90000,
        "devise": "MGA"
      },
      "deleted_at": null
    }
  }
  ```

### `DELETE /api/v2/orders/{id}`
Supprime une commande selon les règles métier.
- **Codes :** `204`, `400`, `404`
- **Exemple :**
  ```bash
  curl -i -s -X DELETE http://localhost:8000/api/v2/orders/1
  ```
- **Réponse (`204`) :** corps vide.

---

## Guide de migration v1 vers v2

1. Pointer les appels de `/api/v1/orders` vers `/api/v2/orders` avant le `30 juin 2027`.
2. Lire les listes depuis `response.data` et la pagination dans `response.meta`.
3. Remplacer la clé `date_order` par `date_commande` et exploiter `montant.valeur` / `montant.devise`.
4. Adapter le parsing d'erreurs vers `erreur.code`, `erreur.message` et `erreur.champs`.
5. Vérifier l'en-tête `Location` sur les créations `201`.