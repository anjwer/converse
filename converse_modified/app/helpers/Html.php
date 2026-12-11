<?php
namespace app\helpers;

class Html {
  /** Échappe une valeur avant de l'afficher dans une vue (anti-XSS). */
  public static function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }
}
