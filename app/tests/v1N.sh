#!/bin/bash
# tests/v1.sh — test de non-régression de l'API v1
# Usage : ./tests/v1.sh [base_url]
# Enregistre les réponses dans /tmp/v1_*.json et affiche un résumé.

BASE="${1:-http://localhost:8000/api/v1}"
OUT="/tmp/v1"
mkdir -p "$OUT"

# 1) Liste
curl -s -o "$OUT/orders_list.json" -w "GET /orders → %{http_code}\n" "$BASE/orders"

# 2) Un élément (on prend le premier ID de la liste, ou 1 par défaut)
FIRST_ID=$(curl -s "$BASE/orders" | python3 -c "import sys,json; d=json.load(sys.stdin); print(d[0]['id'] if d else 1)")
curl -s -o "$OUT/order_one.json" -w "GET /orders/$FIRST_ID → %{http_code}\n" "$BASE/orders/$FIRST_ID"

# 3) Élément inexistant (404)
curl -s -o "$OUT/order_404.json" -w "GET /orders/99999 → %{http_code}\n" "$BASE/orders/99999"

# 4) Route API inexistante (404)
curl -s -o "$OUT/route_404.json" -w "GET /inconnu → %{http_code}\n" "$BASE/inconnu"

# 5) Création (201)
curl -s -o "$OUT/order_create.json" -w "POST /orders → %{http_code}\n" \
  -X POST "$BASE/orders" \
  -H "Content-Type: application/json" \
  -d '{"id_customer":1,"id_user":1,"items":[{"product_id":1,"quantity":1}]}'

# 6) Validation (400)
curl -s -o "$OUT/order_400.json" -w "POST /orders (invalide) → %{http_code}\n" \
  -X POST "$BASE/orders" \
  -H "Content-Type: application/json" \
  -d '{"id_customer":99999,"id_user":1,"items":[]}'

echo "Réponses enregistrées dans $OUT/"