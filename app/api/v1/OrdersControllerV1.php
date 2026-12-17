<?php
namespace app\api\v1;

use app\api\Reponse;
use app\models\Orders;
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
}