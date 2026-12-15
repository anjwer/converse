<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Color;
use app\models\Category;
use app\models\Model as ProductModel;
use app\models\Product;
use PDO;

class ProductController {

    private const SELECT_PRODUCTS = '
        SELECT p.id, p.size, p.price, p.stock, p.image_url, p.description,
               m.label AS model_name, m.top_type,
               c.label AS category,
               col.label AS color
        FROM product p
        JOIN model m    ON m.id = p.id_model
        JOIN category c ON c.id = m.id_category
        JOIN color col  ON col.id = p.id_color
        WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL AND c.deleted_at IS NULL';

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
            'categories' => $db->query('SELECT id, label FROM category WHERE deleted_at IS NULL ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
            'models' => $db->query('SELECT id, label FROM model WHERE deleted_at IS NULL ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
            'colors' => $db->query('SELECT id, label FROM color ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
            'sizes' => $db->query('SELECT DISTINCT size FROM product WHERE deleted_at IS NULL ORDER BY size')->fetchAll(PDO::FETCH_COLUMN),
        ]);
    }

    public function catalog() {
        $this->app->json($this->findProducts($this->app->db(), $this->filters()));
    }

    public function show($id) {
        $stmt = $this->app->db()->prepare(self::SELECT_PRODUCTS . ' AND p.id = :id');
        $stmt->execute([':id' => (int) $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $this->notFound();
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
        if (!empty($f['stock_low'])) {
            $threshold = (int) $db->query('SELECT low_stock_threshold FROM alert WHERE id = 1')->fetchColumn();
            $where[] = 'p.stock IS NOT NULL AND p.stock < :stock_threshold';
            $params[':stock_threshold'] = $threshold;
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
            . ($where ? ' AND ' . implode(' AND ', $where) : '')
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
        $filters['stock_low'] = isset($_GET['stock_low']) && $_GET['stock_low'] === '1';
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

	private function saveProduct(?int $productId): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			$this->app->redirect($productId === null ? '/products/create' : '/products/' . $productId . '/edit');
			return;
		}

		$submissionKey = '';
		if ($productId === null) {
			$submissionKey = isset($_POST['submission_key']) && is_string($_POST['submission_key'])
				? $_POST['submission_key']
				: '';
			$completedRedirect = Auth::completedSubmissionRedirect('product.create', $submissionKey);
			if ($completedRedirect !== null) {
				$this->app->redirect($completedRedirect);
				return;
			}
			if (!Auth::hasPendingSubmissionKey('product.create', $submissionKey)) {
				Auth::flash('error', t('network.invalid_submission'));
				$this->app->redirect('/products/create');
				return;
			}
		}

		$db = $this->app->db();
		$productModel = new Product($db);

		if ($productId !== null && !$productModel->findById($productId)) {
			$this->notFound();
			return;
		}

		[$values, $errors] = $this->validateProduct($db, $productModel, $productId);
		if ($errors) {
			$this->renderForm($values, $errors, $productId);
			return;
		}

		$productModel->id_model    = (int) $values['id_model'];
		$productModel->size        = (float) $values['size'];
		$productModel->id_color    = (int) $values['id_color'];
		$productModel->price       = (float) $values['price'];
		$productModel->stock       = (int) $values['stock'];
		$productModel->description = $values['description'] === '' ? null : $values['description'];
		$productModel->image_url   = $values['image_url'] === '' ? null : $values['image_url'];

		if ($productId === null) {
			$productModel->create();
			Auth::completeSubmissionKey('product.create', $submissionKey, '/products/' . $productModel->id);
			Auth::flash('success', 'Product created.');
		} else {
			$productModel->id = $productId;
			$productModel->update();
			Auth::flash('success', 'Product updated.');
		}

		$this->app->redirect('/products/' . $productModel->id);
	}

	public function delete($id): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			$this->app->redirect('/products');
			return;
		}

		$productId = (int) $id;
		$productModel = new Product($this->app->db());

		if (!$productModel->findById($productId)) {
			$this->notFound();
			return;
		}

		$productModel->id = $productId;
		if (!$productModel->delete()) {
			Auth::flash('error', 'This product is no longer available.');
			$this->app->redirect('/products');
			return;
		}

		$isPermanent = Auth::role() === Auth::ROLE_ADMIN;
		Audit::log(
			$isPermanent ? 'product.permanent_delete' : 'product.soft_delete',
			'product',
			$productId
		);
		Auth::flash('success', $isPermanent ? 'Product permanently deleted.' : 'Product moved to trash.');
		$this->app->redirect('/products');
	}

	private function renderForm(array $values, array $errors, ?int $productId): void {
		if ($errors) {
			$this->app->response()->status(422);
		}

		$db = $this->app->db();
		$isEdit = $productId !== null;

		$this->app->render('modal', [
			'title' => ($isEdit ? 'Edit product' : 'Add product') . ' — MyKonversa',
			'page' => 'product/form',
			'formTitle' => $isEdit ? 'Edit product' : 'Add product',
			'action' => $isEdit ? '/products/' . $productId : '/products',
			'submitLabel' => $isEdit ? 'Save changes' : 'Create product',
			'cancelUrl' => $isEdit ? '/products/' . $productId : '/products',
			'values' => $values,
			'errors' => $errors,
			'csrfToken' => Auth::csrfToken(),
			'submissionKey' => $isEdit ? null : Auth::issueSubmissionKey('product.create'),
			'models' => $db->query('SELECT id, label, top_type FROM model WHERE deleted_at IS NULL ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
			'colors' => $db->query('SELECT id, label FROM color ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),
		]);
	}

	private function validateProduct(PDO $db, Product $productModel, ?int $productId): array {
		$values = [
			'id_model'    => trim((string) ($_POST['id_model'] ?? '')),
			'size'        => trim((string) ($_POST['size'] ?? '')),
			'id_color'    => trim((string) ($_POST['id_color'] ?? '')),
			'price'       => trim((string) ($_POST['price'] ?? '')),
			'stock'       => trim((string) ($_POST['stock'] ?? '0')),
			'description' => trim((string) ($_POST['description'] ?? '')),
			'image_url'   => trim((string) ($_POST['image_url'] ?? '')),
		];
		$errors = [];

		if ($values['id_model'] === '' || !ctype_digit($values['id_model']) || !$this->recordExists($db, 'model', (int) $values['id_model'])) {
			$errors['id_model'] = 'Please select a valid model.';
		}

		if ($values['size'] === '' || !is_numeric($values['size']) || (float) $values['size'] < 0.5 || (float) $values['size'] > 100) {
			$errors['size'] = 'Size must be between 0.5 and 100.';
		}

		if ($values['id_color'] === '' || !ctype_digit($values['id_color']) || !$this->recordExists($db, 'color', (int) $values['id_color'])) {
			$errors['id_color'] = 'Please select a valid color.';
		}

		if ($values['price'] === '' || !is_numeric($values['price']) || (float) $values['price'] < 0 || (float) $values['price'] > 100000) {
			$errors['price'] = 'Price must be between 0 and 100,000.';
		}

		if ($values['stock'] === '' || !ctype_digit($values['stock']) || (int) $values['stock'] < 0) {
			$errors['stock'] = 'Stock must be a whole number (0 or more).';
		}

		if (mb_strlen($values['description']) > 2000) {
			$errors['description'] = 'Description must be 2000 characters or fewer.';
		}

		if ($values['image_url'] !== '') {
			if (mb_strlen($values['image_url']) > 2048) {
				$errors['image_url'] = 'Image path must be 2048 characters or fewer.';
			} elseif (!str_starts_with($values['image_url'], '/') || str_starts_with($values['image_url'], '//')) {
				$errors['image_url'] = 'Image path must start with "/" (e.g. /assets/image/product.jpg).';
			}
		}

		if (!isset($errors['id_model'], $errors['size'], $errors['id_color'])
			&& $productModel->variantExists((int) $values['id_model'], (float) $values['size'], (int) $values['id_color'], $productId)) {
			$errors['variant'] = 'A product with this model, size, and color already exists.';
		}

		return [$values, $errors];
	}

	private function recordExists(PDO $db, string $table, int $id): bool {
		if ($id <= 0) {
			return false;
		}
		$stmt = $db->prepare("SELECT 1 FROM {$table} WHERE id = ? LIMIT 1");
		$stmt->execute([$id]);
		return (bool) $stmt->fetchColumn();
	}

}
