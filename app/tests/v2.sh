#!/bin/bash
BASE="http://localhost:8000/api/v2"
OUT="/tmp/v2"
mkdir -p "$OUT"
LOG="$OUT/v2.log"
: > "$LOG"

run() {
  local label="$1"
  local file="$2"
  shift 2
  curl -s -o "$OUT/$file" -w "$label -> %{http_code}\n" "$@" | tee -a "$LOG"
}

# Liste + pagination + filtre
run "GET /orders?page=1&limite=5" "liste.json" "$BASE/orders?page=1&limite=5"
run "GET /orders?status=validated" "filtre.json" "$BASE/orders?status=validated"

# Lecture + 404
run "GET /orders/1" "une.json" "$BASE/orders/1"
run "GET /orders/99999" "404.json" "$BASE/orders/99999"

# Création + modification + validation (400)
run "POST /orders" "create.json" \
  -X POST "$BASE/orders" -H "Content-Type: application/json" \
  -d '{"id_customer":2,"id_user":3,"items":[{"id_product":1,"quantity":1,"unit_price":45000}]}'
run "PUT /orders/1" "update.json" \
  -X PUT "$BASE/orders/1" -H "Content-Type: application/json" \
  -d '{"id_customer":2,"id_user":3,"items":[{"id_product":1,"quantity":2,"unit_price":45000}]}'
run "POST /orders (400)" "400.json" \
  -X POST "$BASE/orders" -H "Content-Type: application/json" \
  -d '{"id_customer":null}'

# Suppression (404 si absent, ou 204/400 selon statut)
run "DELETE /orders/99999" "delete_404.json" -X DELETE "$BASE/orders/99999"