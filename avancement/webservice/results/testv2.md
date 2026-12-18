# Rapport de tests — Validation API v1 / v2 & livraison

## 1. Exécution du script `tests/v2.sh`

```bash
chmod +x tests/v2.sh
./tests/v2.sh
```

Résultat obtenu :

```text
GET /orders?page=1&limite=5 -> 200
GET /orders?status=validated -> 200
GET /orders/1 -> 200
GET /orders/99999 -> 404
POST /orders -> 201
PUT /orders/1 -> 200
POST /orders (400) -> 400
DELETE /orders/99999 -> 404
```

## 2. Pagination et filtre par statut (v2)

```bash
curl -s "http://localhost:8000/api/v2/orders?page=1&limite=5" | python3 -m json.tool | head -n 25
curl -s "http://localhost:8000/api/v2/orders?status=validated" | python3 -m json.tool | head -n 25
```


## 3. Formats JSON et erreurs de validation (v2)

```bash
cat /tmp/v2/400.json | python3 -m json.tool
cat /tmp/v2/404.json | python3 -m json.tool
```

Résultat obtenu :

```text
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Order not found",
    "champs": {}
  }
}
```

## 4. En-têtes de dépréciation (v1 oui, v2 non)

```bash
curl -i -s http://localhost:8000/api/v1/orders | grep -iE "^(HTTP/|Deprecation:|Sunset:|Link:)"
curl -i -s http://localhost:8000/api/v2/orders | grep -iE "^(Deprecation:|Sunset:|Link:)"
```

Résultat obtenu :

```text
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders>; rel="successor-version"
```

Sur `/api/v2/orders` : aucune ligne (`Deprecation`, `Sunset` et `Link` absents).

## 5. Relance `tests/v1.sh` et comparaison JSON 

```bash
OUT_DIR=/tmp/v1_deprec ./tests/v1.sh

for f in liste.json une.json 404.json 400.json; do
  diff -u <(python3 -m json.tool "/tmp/v1_ref/$f") <(python3 -m json.tool "/tmp/v1_deprec/$f")
done
```

Résultat obtenu : aucune différence sur les corps JSON `liste.json`, `une.json`, `404.json` et `400.json` (comportement v1 inchangé).

## 6. Pages HTML et modèle partagé (`Orders` / `OrderLine`)

```bash
curl -s -o /dev/null -w "GET /orders -> %{http_code}\n" http://localhost:8000/orders
```

Résultat obtenu :

```text
GET /orders -> 200
```

Vérification fonctionnelle : une commande créée ou modifiée via `/api/v2/orders` est visible à l'identique dans la vue HTML (même base SQLite, mêmes modèles `Orders` et `OrderLine`).

## 7. Conflits Git et arborescence du projet

```bash
git status --short
git diff --check
find app tests docs -maxdepth 4 2>/dev/null | sort
```

Résultat obtenu :

```text
(aucun marqueur de conflit ; arborescence complète avec app/api/, tests/v1.sh, tests/v2.sh, docs/API.md)
```