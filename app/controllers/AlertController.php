<?php
namespace app\controllers;

use app\helpers\Auth;
use app\models\Alert;
use flight\Engine;

class AlertController {
  protected Engine $app;
  public function __construct($app) { $this->app = $app; }

  public function edit(): void {
    $this->app->render('modal', ['title' => 'Alert settings', 'page' => 'alert/edit', 'definitions' => (new Alert($this->app->db()))->getDefinitions()]);
  }

  public function index(): void {
    $alertModel = new Alert($this->app->db());
    $this->app->render('modal', [
      'title' => 'Alerts', 'page' => 'alert/index',
      'definitions' => $alertModel->getDefinitions(),
      'alerts' => $alertModel->calculate(),
      'canEdit' => Auth::hasRole([Auth::ROLE_ADMIN]),
    ]);
  }

  public function save(): void {
    if (!Auth::verifyCsrf()) { Auth::flash('error', 'Your session expired.'); $this->app->redirect('/alerts/settings'); return; }
    $stock = filter_var($_POST['low_stock_threshold'] ?? null, FILTER_VALIDATE_INT);
    $days = filter_var($_POST['overdue_days'] ?? null, FILTER_VALIDATE_INT);
    if ($stock === false || $stock < 0 || $days === false || $days < 1) {
      Auth::flash('error', 'Enter a stock threshold of 0 or more and a delay of at least 1 day.');
      $this->app->redirect('/alerts/settings'); return;
    }
    (new Alert($this->app->db()))->saveDefinitions($stock, $days);
    Auth::flash('success', 'Alert definitions updated.');
    $this->app->redirect('/alerts/settings');
  }
}
