<?php
namespace app\api;

use Flight;

/**
 * Helpers pour les réponses JSON de l'API.
 * Toutes les réponses ont le bon Content-Type et le bon code HTTP.
 */
class Reponse {

  /** Réponse de succès (200 par défaut, 201 pour une création). */
  public static function ok($data, int $code = 200): void {
    Flight::json($data, $code);
  }

  /** Réponse d'erreur simple (format v1). */
  public static function erreur(string $message, int $code): void {
    Flight::json(['erreur' => $message], $code);
  }

  /**
   * Réponse d'erreur détaillée (format v2, utilisé à partir de la Phase 7).
   * On la met ici dès maintenant pour ne pas avoir à déplacer.
   */
  public static function erreurDetaillee(string $codeErreur, string $message, array $champs = [], int $httpCode = 400): void {
    $payload = [
      'erreur' => [
        'code'    => $codeErreur,
        'message' => $message,
      ],
    ];
    if ($champs !== []) {
      $payload['erreur']['champs'] = $champs;
    }
    Flight::json($payload, $httpCode);
  }
}