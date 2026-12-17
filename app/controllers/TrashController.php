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
use PDOException;

class TrashController {

  protected Engine $app;

  private const ENTITY_MODELS = [
    'customer' => Customer::class,
    'category' => Category::class,
    'model'    => Model::class,
    'product'  => Product::class,
    'order'    => Orders::class,
    'user'     => User::class,
  ];

  public function __construct($app) {
    $this->app = $app;
  }

  public function index(): void {
    $db = $this->app->db();
    $items = [];
    foreach (self::ENTITY_MODELS as $entity => $class) {
      $items[$entity] = (new $class($db))->findTrashed();
    }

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

    $record = $this->resolveEntity($entity, $id);
    if ($record === null) {
      (new ErrorController($this->app))->show(404);
      return;
    }

    if ($entity === 'user' && (int) (Auth::user()['id'] ?? 0) === $id) {
      Auth::flash('error', 'You cannot permanently delete your own account.');
      $this->app->redirect('/trash');
      return;
    }

    if (!$record->isTrashed($id)) {
      Auth::flash('error', 'This item is no longer in the trash.');
      $this->app->redirect('/trash');
      return;
    }

    try {
      $deleted = $entity === 'product' ? $record->forceDelete() : $record->delete();
      if (!$deleted) {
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

  public function restore(string $entity, int $id): void {
    if (!Auth::verifyCsrf()) {
      Auth::flash('error', 'Your session expired. Please try again.');
      $this->app->redirect('/trash');
      return;
    }

    $record = $this->resolveEntity($entity, $id);
    if ($record === null) {
      (new ErrorController($this->app))->show(404);
      return;
    }

    $itemLabel = $record->findLabelById($id);

    try {
      if (!$record->restore($id)) {
        Auth::flash('error', 'This item is no longer in the trash.');
        $this->app->redirect('/trash');
        return;
      }
    } catch (\Throwable $error) {
      error_log('[trash] restore failed: ' . $error->getMessage());
      Auth::flash('error', 'This item could not be restored.');
      $this->app->redirect('/trash');
      return;
    }

    $objectName = match ($entity) {
      'customer' => 'Customer',
      'category' => 'Category',
      'model'    => 'Model',
      'product'  => 'Product',
      'order'    => 'Order',
      'user'     => 'Profile',
    };
    Audit::log($objectName . ' restored from trash', $entity, $id, $itemLabel);
    Auth::flash('success', 'Item restored.');
    $this->app->redirect('/trash');
  }

  /**
   * Instancie le modèle correspondant à l'entité et prépare son id.
   * Retourne null si l'entité n'est pas reconnue.
   */
  private function resolveEntity(string $entity, int $id): ?object {
    $class = self::ENTITY_MODELS[$entity] ?? null;
    if ($class === null) {
      return null;
    }
    $record = new $class($this->app->db());
    $record->id = $id;
    return $record;
  }
}