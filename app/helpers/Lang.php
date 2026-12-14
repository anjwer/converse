<?php
namespace app\helpers;

class Lang {
    private static array $messages = [];
    private static string $locale = 'fr';

    public static function setLocale(string $locale): void {
        self::$locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        self::$messages = [];
    }

    public static function getLocale(): string {
        return self::$locale;
    }

    public static function t(string $key, array $params = []): string {
        if (self::$messages === []) {
            $file = __DIR__ . '/../lang/' . self::$locale . '.php';
            self::$messages = file_exists($file) ? require $file : [];
        }

        $text = self::$messages[$key] ?? $key;

        foreach ($params as $k => $v) {
            $text = str_replace('{' . $k . '}', (string) $v, $text);
        }

        return $text;
    }
}