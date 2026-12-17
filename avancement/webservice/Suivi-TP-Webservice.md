# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire | | |
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | Fait | 15 | 4e7bdf6 |
| 3 | Codes HTTP et erreurs JSON | Fait | 15 | 4e7bdf6 |
| 4 | POST, PUT, DELETE | Fait | 60 | 8a82983 |
| 5 | Validation et format d'erreur v1 | Fait | 15 | 92dbbd3 |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | Fait | 20 | 5911614 |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
-- comandes vides
$ curl -i http://localhost:8000/api/v1/orders
HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 18:33:46 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=d112bcbce6; expires=Sat, 18 Dec 2027 00:33:45 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=3moesln1a4muulqpdom2vbh7no; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

[]

-- avec 1 commande 
$ curl -i http://localhost:8000/api/v1/orders
HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 18:35:15 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=73886bbb5d; expires=Sat, 18 Dec 2027 00:35:15 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=8de1950aqs1f6t9j2jqc0ovjng; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

[{"id":1,"id_customer":2,"id_user":3,"date_order":"2026-12-17 18:34:59","status":"draft","deleted_at":null}]
```

### Partie 3 — 404 JSON

```
-- id inexistant
$ curl -i http://localhost:8000/api/v1/orders/99999
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Thu, 17 Dec 2026 18:36:27 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=1f209bcb3c; expires=Sat, 18 Dec 2027 00:36:27 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=k1tvlho8iokp63qseoh5njulch; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Order not found"}

-- route inexistant
curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Thu, 17 Dec 2026 18:37:07 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=6d6561a340; expires=Sat, 18 Dec 2027 00:37:07 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=c7dfidge4g73j2i7q017l7hk60; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Route not found"}
```

### Partie 4 — POST / PUT / DELETE

```
-- POST ( créer une commande)
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"id_customer":1,"id_user":1,"items":[{"product_id":1,"quantity":2}]}'
HTTP/1.1 201 Created
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:17:05 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=d92d075ffc; expires=Sat, 18 Dec 2027 01:17:05 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=0jiusl8bb0d6k0c5ttetdl25vv; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Location: /api/v1/orders/2
Content-Type: application/json

{"id":2,"id_customer":1,"id_user":1,"date_order":"2026-12-17 19:17:05","status":"draft","deleted_at":null}

-- PUT (update)
curl -i -X PUT http://localhost:8000/api/v1/orders/1 \
  -H "Content-Type: application/json" \
  -d '{"id_customer":1,"id_user":3,"items":[{"product_id":1,"quantity":3}]}'
HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:23:52 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=e36e69b70b; expires=Sat, 18 Dec 2027 01:23:52 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=moatdbfhodrhfudb59ojiaecie; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"id":1,"id_customer":1,"id_user":3,"date_order":"2026-12-17 18:34:59","status":"draft","deleted_at":null}

-- DELETE
$ curl -i -X DELETE http://localhost:8000/api/v1/orders/4
HTTP/1.1 204 No Content
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:43:52 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=132eb3f77b; expires=Sat, 18 Dec 2027 01:43:52 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=kpuf2q6rt9i30pr1ob7vg60jbq; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=UTF-8


```

### Partie 5 — Validation (400)

```
$ curl -i -X POST http://localhost:8000/api/v1/orders curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"id_customer":99999,"id_user":3,"items":[{"product_id":1,"quantity":1}]}'
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:57:20 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=6d9d447a22; expires=Sat, 18 Dec 2027 01:57:20 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=8qo0nl1gp3hg08i3pj65tburbj; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"id_customer: client introuvable"}

--
$ curl -i -X POST http://localhost:800curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"id_customer":2,"id_user":3,"items":[]}'
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:57:42 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=1edca42526; expires=Sat, 18 Dec 2027 01:57:42 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=cn4p1fk7oc6vsiej9dbdbonm5j; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"items: obligatoire, au moins un produit"}

--
$ curl -i -X POST http://localcurl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"id_customer":2,"id_user":3,"items":[{"product_id":99999,"quantity":1}]}'
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:57:56 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=2c9745e18d; expires=Sat, 18 Dec 2027 01:57:56 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=uom1afgen70t89dpspjk8skb2c; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"items: product_id invalide ou inconnu \u00e0 l'index 0"}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -is http://localhost:8000/api/v1/orders | head -20
HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 20:27:34 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=560bd39ba8; expires=Sat, 18 Dec 2027 02:27:34 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=1vgqnprg55lvt34veil0lqph59; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders>; rel="successor-version"
Content-Type: application/json

[{"id":5,"id_customer":2,"id_user":3,"date_order":"2026-12-17 19:58:06","status":"draft","deleted_at":null},{"id":3,"id_customer":1,"id_user":3,"date_order":"2026-12-17 19:35:46","status":"validated","deleted_at":null},{"id":2,"id_customer":1,"id_user":1,"date_order":"2026-12-17 19:17:05","status":"draft","deleted_at":null}]
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Les clients existants ignorent les champs qu'ils ne connaissent pas (JSON est tolérant). |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Un client qui lit response.date_cmd reçoit undefined / null après le renommage. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Un client qui fait order.montant * 2 obtient NaN (multiplication d'un objet par un nombre). |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Paramètre facultatif : sans le paramètre, le comportement est inchangé. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Un client qui itère sur la réponse (response.forEach(...)) casse car response n'est plus un tableau mais un objet. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Un client qui traite [] comme « aucun résultat » reçoit maintenant une erreur HTTP 404 qu'il n'attend pas. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 8 | Les routes API démarrent une session PHP (`PHPSESSID` + `Set-Cookie`) via `Auth::start()` dans `services.php`, ce qui n'est pas nécessaire pour une API publique. |  |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


