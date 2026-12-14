<?php
namespace app\controllers;

use app\helpers\Auth;
use app\helpers\Lang;
use app\models\UserPreference;
use flight\Engine;

class PreferenceController {
    protected Engine $app;

    public function __construct($app) {
        $this->app = $app;
    }

    public function index(): void {
        $userId = (int) Auth::user()['id'];
        $prefs = (new UserPreference($this->app->db()))->findByUser($userId);

        $this->app->render('modal', [
            'title' => 'Préférences — MyConverse',
            'page' => 'preference/index',
            'prefs' => $prefs,
        ]);
    }

    public function save(): void {
        if (!Auth::verifyCsrf()) {
            Auth::flash('error', 'Session expirée.');
            $this->app->redirect('/preferences');
            return;
        }

        $userId = (int) Auth::user()['id'];
        $language = $_POST['language'] ?? 'fr';
        if (!in_array($language, ['fr', 'en'], true)) {
            $language = 'fr';
        }
        $notifications = isset($_POST['notifications']) ? 1 : 0;

        (new UserPreference($this->app->db()))->save($userId, $language, $notifications);

        // Mettre à jour la langue immédiatement pour la requête suivante
        Lang::setLocale($language);

        Auth::flash('success', t('pref.saved'));
        $this->app->redirect('/preferences');
    }
}