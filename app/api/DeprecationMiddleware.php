<?php
namespace app\api;

use Flight;

class DeprecationMiddleware {

  // Date de retrait prévue de la v1 
  private const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';

  // URL de la version de remplacement. 
  private const SUCCESSOR = '/api/v2/orders';

  public function before(): void {
    $response = Flight::response();
    $response->header('Deprecation', 'true');
    $response->header('Sunset', self::SUNSET);
    $response->header('Link', '<' . self::SUCCESSOR . '>; rel="successor-version"');
  }
}