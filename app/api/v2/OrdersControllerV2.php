<?php
namespace app\api\v2;

use app\api\Reponse;
use app\models\Orders;
use Flight;

class OrdersControllerV2 {

  /** GET /api/v2/orders — liste paginée et filtrable. */
  public function index(): void {
    $query = Flight::request()->query;
    $page = max(1, (int) ($query['page'] ?? 1));
    $limite = min(100, max(1, (int) ($query['limite'] ?? 10)));
    $offset = ($page - 1) * $limite;
    $status = isset($query['status']) && $query['status'] !== '' ? (string) $query['status'] : null;

    $ordersModel = new Orders(Flight::db());
    $orders = $ordersModel->findAll();

    if ($status !== null) {
      $orders = array_values(array_filter($orders, static function ($order) use ($status): bool {
        $row = is_object($order) ? get_object_vars($order) : (array) $order;
        return ($row['status'] ?? null) === $status;
      }));
    }

    $total = count($orders);
    $slice = array_slice($orders, $offset, $limite);

    Reponse::ok([
      'data' => OrdersPresenterV2::presenterListe($slice),
      'meta' => [
        'page'   => $page,
        'limite' => $limite,
        'total'  => $total,
      ],
    ]);
  }

  /** GET /api/v2/orders/@id */
  public function show(int $id): void {
    $order = (new Orders(Flight::db()))->findById($id);
    if (!$order) {
      $this->erreurV2('NOT_FOUND', 'Order not found', 404);
      return;
    }
    Reponse::ok([
      'data' => OrdersPresenterV2::presenter($order),
    ]);
  }

  /** POST /api/v2/orders */
  public function store(): void {
    $data = $this->readJsonBody();
    if ($data === null) {
      $this->erreurV2('INVALID_JSON', 'Invalid JSON body', 400);
      return;
    }

    $ordersModel = new Orders(Flight::db());
    [$values, $errors] = $ordersModel->valider($data, null);
    if ($errors) {
      $this->erreurV2('VALIDATION', 'Validation failed', 400, (array) $errors);
      return;
    }

    try {
      $orderId = $ordersModel->createWithItems(
        $values['id_customer'],
        $values['id_user'],
        $values['items']
      );
    } catch (\Throwable $e) {
      $this->erreurV2('CREATE_FAILED', 'Order could not be created: ' . $e->getMessage(), 400);
      return;
    }

    $order = $ordersModel->findById($orderId);
    Flight::response()->header('Location', '/api/v2/orders/' . $orderId);
    Reponse::ok([
      'data' => OrdersPresenterV2::presenter($order),
    ], 201);
  }

  /** PUT /api/v2/orders/@id */
  public function update(int $id): void {
    $data = $this->readJsonBody();
    if ($data === null) {
      $this->erreurV2('INVALID_JSON', 'Invalid JSON body', 400);
      return;
    }

    $ordersModel = new Orders(Flight::db());
    $existing = $ordersModel->findById($id);
    if (!$existing) {
      $this->erreurV2('NOT_FOUND', 'Order not found', 404);
      return;
    }

    [$values, $errors] = $ordersModel->valider($data, $id);
    if ($errors) {
      $this->erreurV2('VALIDATION', 'Validation failed', 400, (array) $errors);
      return;
    }

    $userId = (int) $existing->id_user;

    try {
      $ordersModel->updateWithItems($id, $userId, $values['id_customer'], $values['items']);
    } catch (\Throwable $e) {
      $this->erreurV2('UPDATE_FAILED', 'Order could not be updated: ' . $e->getMessage(), 400);
      return;
    }

    $order = $ordersModel->findById($id);
    Reponse::ok([
      'data' => OrdersPresenterV2::presenter($order),
    ]);
  }

  /** DELETE /api/v2/orders/@id */
  public function destroy(int $id): void {
    $ordersModel = new Orders(Flight::db());
    $existing = $ordersModel->findById($id);
    if (!$existing) {
      $this->erreurV2('NOT_FOUND', 'Order not found', 404);
      return;
    }

    if ($existing->status !== 'cancelled') {
      $this->erreurV2('INVALID_STATE', 'Only cancelled orders can be deleted', 400);
      return;
    }

    $ordersModel->id = $id;
    if (!$ordersModel->delete()) {
      $this->erreurV2('DELETE_FAILED', 'Order could not be deleted', 400);
      return;
    }

    Flight::response()->status(204);
  }

  private function readJsonBody(): ?array {
    $raw = Flight::request()->getBody();
    if ($raw === '' || $raw === null) {
      return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
  }

  private function erreurV2(string $code, string $message, int $httpCode, array $champs = []): void {
    Flight::json([
      'erreur' => [
        'code'    => $code,
        'message' => $message,
        'champs'  => (object) $champs,
      ],
    ], $httpCode);
  }
}