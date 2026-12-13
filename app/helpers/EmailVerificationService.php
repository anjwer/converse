<?php
namespace app\helpers;

use app\models\EmailVerificationToken;
use flight\Engine;

class EmailVerificationService {

  public const TOKEN_TTL_HOURS = 24;
  public const MAX_EMAILS_PER_HOUR = 3;

  public static function send(Engine $app, int $userId, string $email): string {
    $db = $app->db();
    $tokens = new EmailVerificationToken($db);
    $tokens->purgeOlderThan(date('Y-m-d H:i:s', time() - 7 * 86400));
    $since = date('Y-m-d H:i:s', time() - 3600);

    if ($tokens->countSince($userId, $since) >= self::MAX_EMAILS_PER_HOUR) {
      Audit::log('auth.email_verification_throttled', 'user', $userId);
      return 'throttled';
    }

    $tokens->invalidateForUser($userId);
    $token = bin2hex(random_bytes(32));
    $tokens->create(
      $userId,
      $email,
      hash('sha256', $token),
      date('Y-m-d H:i:s', time() + self::TOKEN_TTL_HOURS * 3600)
    );

    $link = self::baseUrl($app) . '/verification-email/' . $token;
    $body = "Hello,\n\n"
      . "Confirm this e-mail address to activate or update your Konversa account:\n\n"
      . $link . "\n\n"
      . "This link can be used once and expires in " . self::TOKEN_TTL_HOURS . " hours.\n"
      . "If you did not request this, you can ignore this message.\n";

    try {
      $sent = Mailer::send($app->get('mail') ?: [], $email, 'Verify your e-mail address', $body);
    } catch (\Throwable $e) {
      error_log('[mailer] ' . $e->getMessage());
      $sent = false;
    }

    if (!$sent) {
      $tokens->invalidateForUser($userId);
      Audit::log('auth.email_verification_mail_failed', 'user', $userId);
      return 'failed';
    }

    Audit::log('auth.email_verification_sent', 'user', $userId);
    return 'sent';
  }

  public static function baseUrl(Engine $app): string {
    $cfg = $app->get('mail') ?: [];
    if (!empty($cfg['base_url'])) {
      return rtrim((string) $cfg['base_url'], '/');
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host) !== 1) {
      $host = 'localhost';
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . $host;
  }
}
