<?php

namespace app\controllers;

use app\models\Product;
use PDO;

class ProductController {

    private const SELECT_PRODUCTS = '
        SELECT p.id, p.size, p.price, p.image_url, p.description,
               m.label AS model_name, m.top_type,
               c.label AS category,
               col.label AS color
        FROM product p
        JOIN model m    ON m.id = p.id_model
        JOIN category c ON c.id = m.id_category
        JOIN color col  ON col.id = p.id_color';

    protected $app;

    public function __construct($app) {
        $this->app = $app;
    }

    public function index() {
        $db = $this->app->db();
        $filters = $this->filters();

        $this->app->render('modal', [
            'title' => 'Products — MyKonversa',
            'page' => 'product/list',
            'products' => $this->findProducts($db, $filters),
            'filters' => $filters,
            'categories' => $db->query('SELECT id, label FROM category ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
            'models' => $db->query('SELECT id, label FROM model ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
            'colors' => $db->query('SELECT id, label FROM color ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
            'sizes' => $db->query('SELECT DISTINCT size FROM product ORDER BY size')->fetchAll(PDO::FETCH_COLUMN),
        ]);
    }

    public function catalog() {
        $this->app->json($this->findProducts($this->app->db(), $this->filters()));
    }

    public function show($id) {
        $stmt = $this->app->db()->prepare(self::SELECT_PRODUCTS . ' WHERE p.id = :id');
        $stmt->execute([':id' => (int) $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $this->app->response()->status(404);
            $this->app->render('modal', [
                'title' => 'Page not found — MyKonversa',
                'page' => 'page_error',
            ]);
            return;
        }

        $this->app->render('modal', [
            'title' => $product['model_name'] . ' — MyKonversa',
            'page' => 'product/detail',
            'product' => $product,
        ]);
    }

    private function findProducts(PDO $db, array $f): array {
        $where = [];
        $params = [];

        if ($f['search'] !== '') {
            $where[] = 'm.label LIKE :search';
            $params[':search'] = '%' . $f['search'] . '%';
        }
        if ($f['category'] !== '') {
            $where[] = 'c.id = :category';
            $params[':category'] = $f['category'];
        }
        if ($f['model'] !== '') {
            $where[] = 'm.id = :model';
            $params[':model'] = $f['model'];
        }
        if ($f['top_type'] !== '') {
            $where[] = 'm.top_type = :top_type';
            $params[':top_type'] = $f['top_type'];
        }
        if ($f['color'] !== '') {
            $where[] = 'col.id = :color';
            $params[':color'] = $f['color'];
        }
        if ($f['size'] !== '') {
            $where[] = 'p.size = :size';
            $params[':size'] = $f['size'];
        }
        if ($f['max_price'] !== '') {
            $where[] = 'p.price <= :max_price';
            $params[':max_price'] = $f['max_price'];
        }

        $order = match ($f['sort']) {
            'price-asc'  => 'p.price ASC',
            'price-desc' => 'p.price DESC',
            default      => 'm.label ASC, p.size ASC',
        };

        $sql = self::SELECT_PRODUCTS
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . $order;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function filters(): array {
        $keys = [
            'search' => 'search',
            'category' => 'categorie',
            'model' => 'modele',
            'top_type' => 'top_type',
            'color' => 'couleur',
            'size' => 'taille',
            'max_price' => 'prix_max',
            'sort' => 'sort',
        ];
        $filters = [];
        foreach ($keys as $key => $legacyKey) {
            $value = $_GET[$key] ?? $_GET[$legacyKey] ?? '';
            $filters[$key] = is_string($value) ? trim($value) : '';
        }
        return $filters;
    }

	private function notFound() {
		$this->app->response()->status(404);
		$this->app->render('modal', [
			'title' => 'Page not found — MyKonversa',
			'page' => 'page_error',
		]);
	}

    public function createForm() {
		$modelId = isset($_GET['id_model']) && is_scalar($_GET['id_model']) ? (int) $_GET['id_model'] : '';
		$this->renderForm(['id_model' => $modelId], [], null);
	}

	public function editForm($id) {
		$product = new Product($this->app->db());
		$values = $product->findById((int) $id);

		if (!$values) {
			$this->notFound();
			return;
		}

		$this->renderForm($values, [], (int) $id);
	}

	public function store() {
		$this->saveProduct(null);
	}

	public function update($id) {
		$this->saveProduct((int) $id);
	}

	private function saveProduct(?int $productId) {
		$db = $this->app->db();
		$productModel = new Product($db);
		$existing = $productId === null ? null : $productModel->findById($productId);
    }

}
