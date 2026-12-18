# Guide de test — Phase 10 (Dépréciation de la v1)

## 1. En-têtes présents sur v1

```bash
curl -i -s http://localhost:8000/api/v1/orders | grep -iE "^(HTTP/|Deprecation:|Sunset:|Link:)"
```

Résultat obtenu :

```text
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders>; rel="successor-version"
```

## 2. En-têtes absents sur v2

```bash
curl -i -s http://localhost:8000/api/v2/orders | grep -iE "^(Deprecation:|Sunset:|Link:)"
```

Résultat obtenu : aucune ligne (`Deprecation`, `Sunset` et `Link` ne doivent pas apparaître sur `/api/v2`).

## 3. Version inexistante -> 404 JSON

```bash
curl -i -s http://localhost:8000/api/v9/orders | head -n 25
```

Résultat obtenu :

```text
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Fri, 18 Dec 2026 03:41:19 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=39859e84b8; expires=Sat, 18 Dec 2027 09:41:19 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=10e8amb5ej5dn1o4cv20fvv8pd; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Route not found"}
```

## 4. Relancer les tests v1 et comparer uniquement les corps JSON (sans jq)

```bash
OUT_DIR=/tmp/v1_deprec ./tests/v1.sh

diff -u \
  <(python3 -c 'import json,sys; print(json.dumps(json.load(open(sys.argv[1])), sort_keys=True, indent=2))' /tmp/v1_ref/liste.json) \
  <(python3 -c 'import json,sys; print(json.dumps(json.load(open(sys.argv[1])), sort_keys=True, indent=2))' /tmp/v1_deprec/liste.json)
```

Résultat attendu : aucune sortie sur `diff -u` (corps JSON v1 inchangé malgré l'ajout des en-têtes).