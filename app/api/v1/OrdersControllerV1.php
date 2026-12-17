<?php
namespace app\api\v1;

use app\api\Reponse;
use app\models\Customer;
use app\models\Orders;
use app\models\Product;
use Flight;

class OrdersControllerV1 {

  /** GET /api/v1/orders — liste des commandes non supprimées. */
  public function index(): void {
    $db = Flight::db();
    $orders = (new Orders($db))->findAll();
    Reponse::ok(OrdersPresenterV1::presenterListe($orders));
  }

  /** GET /api/v1/orders/@id — détail d'une commande, ou 404. */
  public function show(int $id): void {
    $db = Flight::db();
    $order = (new Orders($db))->findById($id);
    if (!$order) {
      Reponse::erreur('Order not found', 404);
      return;
    }
    Reponse::ok(OrdersPresenterV1::presenter($order));
  }

  /** POST /api/v1/orders — créer une commande. */
  public function store(): void {
    $data = $this->readJsonBody();
    if ($data === null) {
      Reponse::erreur('Invalid JSON body', 400);
      return;
    }

    [$values, $errors] = $this->validate($data, null);
    if ($errors) {
      Reponse::erreur($this->firstError($errors), 400);
      return;
    }

    $db = Flight::db();
    try {
      $orderId = (new Orders($db))->createWithItems(
        $values['id_customer'],
        $values['id_user'],
        $values['items']
      );
    } catch (\Throwable $e) {
      Reponse::erreur('Order could not be created: ' . $e->getMessage(), 400);
      return;
    }

    $order = (new Orders($db))->findById($orderId);
    Flight::response()->header('Location', '/api/v1/orders/' . $orderId);
    Reponse::ok(OrdersPresenterV1::presenter($order), 201);
  }

  /** PUT /api/v1/orders/@id — modifier une commande (client + lignes). */
  public function update(int $id): void {
    $data = $this->readJsonBody();
    if ($data === null) {
      Reponse::erreur('Invalid JSON body', 400);
      return;
    }

    $db = Flight::db();
    $orders = new Orders($db);
    $existing = $orders->findById($id);
    if (!$existing) {
      Reponse::erreur('Order not found', 404);
      return;
    }

    [$values, $errors] = $this->validate($data, $id);
    if ($errors) {
      Reponse::erreur($this->firstError($errors), 400);
      return;
    }

    // On utilise l'id_user de la commande existante, pas celui du payload
    $userId = (int) $existing->id_user;

    try {
      $orders->updateWithItems($id, $userId, $values['id_customer'], $values['items']);
    } catch (\Throwable $e) {
      Reponse::erreur('Order could not be updated: ' . $e->getMessage(), 400);
      return;
    }

    $order = (new Orders($db))->findById($id);
    Reponse::ok(OrdersPresenterV1::presenter($order));
  }


  /** DELETE /api/v1/orders/@id — supprime (soft delete) une commande annulée. */
  public function destroy(int $id): void {
    $db = Flight::db();
    $orders = new Orders($db);
    $existing = $orders->findById($id);
    if (!$existing) {
      Reponse::erreur('Order not found', 404);
      return;
    }

    if ($existing->status !== 'cancelled') {
      Reponse::erreur('Only cancelled orders can be deleted', 400);
      return;
    }

    $orders->id = $id;
    if (!$orders->delete()) {
      Reponse::erreur('Order could not be deleted', 400);
      return;
    }

    Flight::response()->status(204);
  }

  /* ---------- Interne ---------- */

  private function readJsonBody(): ?array {
    $raw = Flight::request()->getBody();
    if ($raw === '' || $raw === null) {
      return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
  }

  private function validate(array $data, ?int $exceptId): array {
    $db = Flight::db();
    $values = [];
    $errors = [];

    // id_customer (obligatoire)
    $idCustomer = filter_var($data['id_customer'] ?? null, FILTER_VALIDATE_INT);
    if ($idCustomer === false || $idCustomer < 1) {
      $errors['id_customer'] = 'id_customer is required and must be a positive integer';
    } else {
      $customer = (new Customer($db))->findById((int) $idCustomer);
      if (!$customer) {
        $errors['id_customer'] = 'Customer not found';
      } else {
        $values['id_customer'] = (int) $idCustomer;
      }
    }

    // id_user (obligatoire pour create seulement, ignoré pour update)
    if ($exceptId === null) {
      $idUser = filter_var($data['id_user'] ?? null, FILTER_VALIDATE_INT);
      if ($idUser === false || $idUser < 1) {
        $errors['id_user'] = 'id_user is required and must be a positive integer';
      } else {
        $values['id_user'] = (int) $idUser;
      }
    }

    // items
    $items = $data['items'] ?? [];
    if (!is_array($items) || $items === []) {
      $errors['items'] = 'items is required and must be a non-empty array';
    } else {
      $quantities = [];
      $products = (new Product($db))->findOrderVariants();
      $productIds = [];
      foreach ($products as $p) {
        $productIds[(int) $p['id']] = true;
      }

      foreach ($items as $i => $item) {
        if (!is_array($item)) {
          $errors['items'] = 'Each item must be an object with product_id and quantity';
          break;
        }
        $pid = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($pid === false || !isset($productIds[(int) $pid])) {
          $errors['items'] = 'Invalid or unknown product_id at index ' . $i;
          break;
        }
        if ($qty === false || $qty < 1) {
          $errors['items'] = 'quantity must be a positive integer at index ' . $i;
          break;
        }
        $quantities[(int) $pid] = ($quantities[(int) $pid] ?? 0) + (int) $qty;
      }

      if (!isset($errors['items'])) {
        $values['items'] = $quantities;
      }
    }

    return [$values, $errors];
  }

  private function firstError(array $errors): string {
    foreach ($errors as $field => $message) {
      return $field . ': ' . $message;
    }
    return 'Validation failed';
  }
}