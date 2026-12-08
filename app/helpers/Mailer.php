<?php
namespace app\helpers;

/**
 * Envoi d'e-mails texte. Le "driver" se règle dans app/config/config.php, clé 'mail' :
 *
 *   'log'        (défaut) n'envoie rien : écrit le message dans app/log/mail.log.
 *                         Idéal en développement : le lien de réinitialisation s'y lit.
 *   'mail'       fonction PHP mail() (nécessite un serveur d'envoi configuré dans php.ini).
 *   'phpmailer'  SMTP via PHPMailer (composer require phpmailer/phpmailer).
 */
class Mailer {

  public static function send(array $cfg, string $to, string $subject, string $body): bool {
    if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
      return false;
    }
    // Pas de retour à la ligne dans les en-têtes (injection d'en-têtes)
    $subject   = str_replace(["\r", "\n"], ' ', $subject);
    $fromEmail = str_replace(["\r", "\n"], '', (string) ($cfg['from_email'] ?? 'no-reply@localhost'));
    $fromName  = str_replace(["\r", "\n"], '', (string) ($cfg['from_name'] ?? 'Konversa'));

    switch ($cfg['driver'] ?? 'log') {
      case 'mail':
        return self::viaMail($to, $subject, $body, $fromEmail, $fromName);
      case 'phpmailer':
        return self::viaPhpMailer($cfg, $to, $subject, $body, $fromEmail, $fromName);
      default:
        return self::viaLog($to, $subject, $body);
    }
  }

  private static function viaLog(string $to, string $subject, string $body): bool {
    $dir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'log';
    if (!is_dir($dir)) {
      mkdir($dir, 0775, true);
    }
    $entry = "=== " . date('Y-m-d H:i:s') . " ===\nTo: $to\nSubject: $subject\n\n$body\n\n";
    return file_put_contents($dir . DIRECTORY_SEPARATOR . 'mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
  }

  private static function viaMail(string $to, string $subject, string $body, string $fromEmail, string $fromName): bool {
    $headers = [
      'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . " <$fromEmail>",
      'MIME-Version: 1.0',
      'Content-Type: text/plain; charset=UTF-8',
    ];
    return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, implode("\r\n", $headers));
  }

  private static function viaPhpMailer(array $cfg, string $to, string $subject, string $body, string $fromEmail, string $fromName): bool {
    $class = 'PHPMailer\\PHPMailer\\PHPMailer';
    if (!class_exists($class)) {
      error_log('[mailer] PHPMailer introuvable : composer require phpmailer/phpmailer');
      return false;
    }
    $smtp = $cfg['smtp'] ?? [];
    $mail = new $class(true); // true => lève des exceptions
    $mail->isSMTP();
    $mail->Host       = (string) ($smtp['host'] ?? 'localhost');
    $mail->Port       = (int) ($smtp['port'] ?? 587);
    $mail->SMTPAuth   = !empty($smtp['user']);
    $mail->Username   = (string) ($smtp['user'] ?? '');
    $mail->Password   = (string) ($smtp['pass'] ?? '');
    $mail->SMTPSecure = (string) ($smtp['secure'] ?? 'tls'); // 'tls' (587) ou 'ssl' (465)
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom($fromEmail, $fromName);
    $mail->addAddress($to);
    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->isHTML(false);
    return (bool) $mail->send();
  }
}
