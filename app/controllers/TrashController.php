<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Category;
use app\models\Customer;
use app\models\Model;
use app\models\Orders;
use app\models\Product;
use app\models\User;
use flight\Engine;
use PDO;
use PDOException;

class TrashController {

  protected Engine $app;

  private const TABLES = [
    'customer' => 'customer',
    'category' => 'category',
    'model' => 'model',
    'product' => 'product',
    'order' => 'orders',
    'user' => 'user',
  ];

  public function __construct($app) {
    $this->app = $app;
  }

  public function index(): void {
    $db = $this->app->db();
    $items = [
      'customer' => $db->query(
        'SELECT id, name AS label, deleted_at FROM customer
         WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
      )->fetchAll(PDO::FETCH_ASSOC),
      'category' => $db->query(
        'SELECT id, label, deleted_at FROM category
         WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
      )->fetchAll(PDO::FETCH_ASSOC),
      'model' => $db->query(
        'SELECT id, label, deleted_at FROM model
         WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
      )->fetchAll(PDO::FETCH_ASSOC),
      'product' => $db->query(
        "SELECT p.id, m.label || ' · size ' || p.size || ' · ' || co.label AS label, p.deleted_at
         FROM product p
         JOIN model m ON m.id = p.id_model
         JOIN color co ON co.id = p.id_color
         WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC"
      )->fetchAll(PDO::FETCH_ASSOC),
      'order' => $db->query(
        "SELECT o.id, 'Order #' || o.id || ' · ' || o.status AS label, o.deleted_at
         FROM orders o
         WHERE o.deleted_at IS NOT NULL ORDER BY o.deleted_at DESC"
      )->fetchAll(PDO::FETCH_ASSOC),
      'user' => $db->query(
        "SELECT id, name || ' · ' || email AS label, deleted_at FROM user
         WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
      )->fetchAll(PDO::FETCH_ASSOC),
    ];

    $this->app->render('modal', [
      'title' => 'Trash — MyKonversa',
      'page' => 'trash/index',
      'items' => $items,
    ]);
  }

  public function delete(string $entity, int $id): void {
    if (!Auth::verifyCsrf()) {
      Auth::flash('error', 'Your session expired. Please try again.');
      $this->app->redirect('/trash');
      return;
    }

    $table = self::TABLES[$entity] ?? null;
    if ($table === null) {
      (new ErrorController($this->app))->show(404);
      return;
    }

    $db = $this->app->db();
    $trashed = $db->prepare("SELECT id FROM {$table} WHERE id = ? AND deleted_at IS NOT NULL");
    $trashed->execute([$id]);
    if (!$trashed->fetchColumn()) {
      Auth::flash('error', 'This item is no longer in the trash.');
      $this->app->redirect('/trash');
      return;
    }

    if ($entity === 'user' && (int) (Auth::user()['id'] ?? 0) === $id) {
      Auth::flash('error', 'You cannot permanently delete your own account.');
      $this->app->redirect('/trash');
      return;
    }

    switch ($entity) {
      case 'customer':
        $record = new Customer($db);
        break;
      case 'category':
        $record = new Category($db);
        break;
      case 'model':
        $record = new Model($db);
        break;
      case 'product':
        $record = new Product($db);
        break;
      case 'order':
        $record = new Orders($db);
        break;
      case 'user':
        $record = new User($db);
        break;
      default:
        (new ErrorController($this->app))->show(404);
        return;
    }

    $record->id = $id;
    try {
      if (!$record->delete()) {
        Auth::flash('error', 'This item could not be permanently deleted.');
        $this->app->redirect('/trash');
        return;
      }
    } catch (PDOException $error) {
      error_log('[trash] permanent deletion failed: ' . $error->getMessage());
      Auth::flash('error', 'This item cannot be permanently deleted while related records still reference it.');
      $this->app->redirect('/trash');
      return;
    }

    Audit::log($entity . '.permanent_delete', $entity, $id, 'Permanently deleted from trash.');
    Auth::flash('success', 'Item permanently deleted.');
    $this->app->redirect('/trash');
  }
}
