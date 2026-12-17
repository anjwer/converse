<?php
namespace app\api\v1;

class OrdersPresenterV1 {

  public static function presenter($order): array {
    if (is_object($order)) {
      return get_object_vars($order);
    }
    return $order;
  }

  public static function presenterListe(array $orders): array {
    return array_map([self::class, 'presenter'], $orders);
  }
}