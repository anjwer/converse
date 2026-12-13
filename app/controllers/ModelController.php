<?php

namespace app\controllers;

use app\models\Model;
use PDO;

class ModelController {

    protected $app;

    public function __construct($app) {
        $this->app = $app;
    }

    public function index(?int $openModelId = null): void {
        $db = $this->app->db();

        $models = $db->query(
            'SELECT m.id, m.label, m.top_type, c.label AS category,
                    COUNT(p.id) AS variant_count,
                    MIN(p.price) AS min_price,
                    MIN(p.image_url) AS image_url
             FROM model m
             JOIN category c ON c.id = m.id_category
             LEFT JOIN product p ON p.id_model = m.id AND p.deleted_at IS NULL
             WHERE m.deleted_at IS NULL AND c.deleted_at IS NULL
             GROUP BY m.id
             ORDER BY m.label ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $rows = $db->query(
            'SELECT p.id, p.id_model, p.size, p.price, p.stock, p.image_url, p.description,
                    co.label AS color
             FROM product p
             JOIN color co ON co.id = p.id_color
             JOIN model m ON m.id = p.id_model
             WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL
             ORDER BY p.size ASC, co.label ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $variantsByModel = [];
        foreach ($rows as $row) {
            $variantsByModel[(int) $row['id_model']][] = $row;
        }

        $openModelLabel = null;
        foreach ($models as $model) {
            if ((int) $model['id'] === $openModelId) {
                $openModelLabel = $model['label'];
                break;
            }
        }

        $this->app->render('modal', [
            'title' => 'Models — MyKonversa',
            'page' => 'model/list',
            'models' => $models,
            'variantsByModel' => $variantsByModel,
            'openModelId' => $openModelId,
            'openModelLabel' => $openModelLabel,
        ]);
    }

    public function show($id): void {
        $modelId = (int) $id;
        $model = (new Model($this->app->db()))->findById($modelId);
        if (!$model) {
            $this->notFound();
            return;
        }

        $this->index($modelId);
    }

    private function notFound(): void {
        $this->app->response()->status(404);
        $this->app->render('modal', [
            'title' => 'Page not found — MyKonversa',
            'page' => 'page_error',
        ]);
    }
}
