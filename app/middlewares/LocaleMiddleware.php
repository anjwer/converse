<?php
namespace app\middlewares;

use app\helpers\Auth;
use app\helpers\Lang;
use app\models\UserPreference;

class LocaleMiddleware {
    private $app;

    public function __construct($app) {
        $this->app = $app;
    }

    public function before(): void {
        $user = Auth::user();
        if (!$user || !isset($user['id'])) {
            Lang::setLocale('fr');
            return;
        }
        $prefs = (new UserPreference($this->app->db()))->findByUser((int) $user['id']);
        Lang::setLocale($prefs['language']);
    }
}