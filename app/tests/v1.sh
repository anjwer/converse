#!/bin/bash
BASE="http://localhost:8000/api/v1"
REF="/tmp/v1_ref"
mkdir -p "$REF"

# 1. Liste
curl -s -o "$REF/liste.json" -w "GET /orders -> %{http_code}\n" "$BASE/orders"

# 2. Lecture
curl -s -o "$REF/une.json" -w "GET /orders/1 -> %{http_code}\n" "$BASE/orders/1"

# 3. 404
curl -s -o "$REF/404.json" -w "GET /orders/99999 -> %{http_code}\n" "$BASE/orders/99999"

# 4. Création
curl -s -o "$REF/create.json" -w "POST /orders -> %{http_code}\n" \
  -X POST "$BASE/orders" -H "Content-Type: application/json" \
  -d '{"id_customer":1,"id_user":1,"items":[{"product_id":1,"quantity":1}]}'

# 5. Modification
curl -s -o "$REF/update.json" -w "PUT /orders/1 -> %{http_code}\n" \
  -X PUT "$BASE/orders/1" -H "Content-Type: application/json" \
  -d '{"id_customer":1,"id_user":1,"items":[{"product_id":1,"quantity":2}]}'

# 6. Erreur de validation
curl -s -o "$REF/400.json" -w "POST /orders (400) -> %{http_code}\n" \
  -X POST "$BASE/orders" -H "Content-Type: application/json" \
  -d '{"id_customer":99999,"id_user":1,"items":[]}'