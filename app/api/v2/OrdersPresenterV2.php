<?php
namespace app\api\v2;

class OrdersPresenterV2 {

  public static function presenter($order): array {
    $row = is_object($order) ? get_object_vars($order) : (array) $order;

    return [
      'id'            => (int) $row['id'],
      'id_customer'   => (int) $row['id_customer'],
      'id_user'       => (int) $row['id_user'],
      'status'        => $row['status'],
      'date_commande' => $row['date_order'],
      'montant'       => ['valeur' => (int) $row['total_amount'], 'devise' => 'MGA'],
      'deleted_at'    => $row['deleted_at'],
    ];
  }

  public static function presenterListe(array $orders): array {
    return array_map([self::class, 'presenter'], $orders);
  }
}
