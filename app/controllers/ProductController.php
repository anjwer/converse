<?php

namespace app\controllers;

use app\helpers\Audit;
use app\models\Color;
use app\models\Category;
use app\models\Model as ProductModel;
use app\models\Product;
use flight\Engine;
use RuntimeException;

class ProductController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index() {
		$db = $this->app->db();
		$product = new Product($db);
		$models = new ProductModel($db);

		$this->app->render('modal', [
			'title' => 'Products — MyConverse',
			'page' => 'product/list',
			'catalog' => $product->filtrer($_GET),
			'filters' => $_GET,
			'categories' => (new Category($db))->findAll(),
			'models' => $models->findAll(),
			'colors' => (new Color($db))->findAll(),
			'sizes' => $product->findAvailableSizes(),
		]);
	}

	public function catalog() {
		$this->app->json((new Product($this->app->db()))->filtrer($_GET));
	}

	public function show($id) {
		$product = new Product($this->app->db());
		$model = $product->findModelDetails((int) $id);

		if (!$model) {
			$this->notFound();
			return;
		}

		$this->app->render('modal', [
			'title' => $model['model_name'] . ' — MyConverse',
			'page' => 'product/detail',
			'product' => $model,
			'variants' => $product->findVariantsByModel((int) $id),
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

		if ($productId !== null && !$existing) {
			$this->notFound();
			return;
		}

		$read = static fn($key) => isset($_POST[$key]) && is_scalar($_POST[$key])
			? trim((string) $_POST[$key])
			: '';
		$values = [
			'id_model' => $read('id_model'),
			'size' => $read('size'),
			'id_color' => $read('id_color'),
			'description' => $read('description'),
			'price' => $read('price'),
			'image_url' => $read('image_url'),
		];

		$modelId = filter_var($values['id_model'], FILTER_VALIDATE_INT);
		$colorId = filter_var($values['id_color'], FILTER_VALIDATE_INT);
		$size = is_numeric($values['size']) ? (float) $values['size'] : 0;
		$price = is_numeric($values['price']) ? (float) $values['price'] : -1;
		$errors = [];

		if ($modelId === false || $modelId < 1 || !(new ProductModel($db))->findById($modelId)) {
			$errors['id_model'] = 'Choose a valid model.';
		}
		if ($colorId === false || $colorId < 1 || !(new Color($db))->findById($colorId)) {
			$errors['id_color'] = 'Choose a valid color.';
		}
		if (!is_finite($size) || $size <= 0 || $size > 100) {
			$errors['size'] = 'Enter a valid shoe size.';
		}
		if (!is_finite($price) || $price < 0 || $price > 100000) {
			$errors['price'] = 'Enter a valid price.';
		}
		if (strlen($values['description']) > 2000) {
			$errors['description'] = 'Description must be 2,000 characters or fewer.';
		}
		if (strlen($values['image_url']) > 2048 || !$this->isValidImagePath($values['image_url'])) {
			$errors['image_url'] = 'Enter a local image path starting with /.';
		}
		if (!$errors && $productModel->variantExists($modelId, $size, $colorId, $productId)) {
			$errors['variant'] = 'A product with this model, size, and color already exists.';
		}

		if ($errors) {
			$this->app->response()->status(422);
			$this->renderForm($values, $errors, $productId);
			return;
		}

		$product = $existing ?: new Product($db);
		$product->id_model = $modelId;
		$product->size = $size;
		$product->id_color = $colorId;
		$product->description = $values['description'];
		$product->price = $price;
		$product->image_url = $values['image_url'] ?: null;
		if ($productId !== null) {
			$product->id = $productId;
			$saved = $product->update();
		} else {
			$saved = $product->create();
		}

		if (!$saved) {
			throw new RuntimeException('Product could not be saved.');
		}

		Audit::log($productId !== null ? 'product.update' : 'product.create', 'product', (int) $product->id);
		$this->app->redirect('/products/model/' . $modelId);
	}

	private function renderForm(array $values, array $errors, ?int $productId) {
		$db = $this->app->db();
		$title = $productId === null ? 'Add product' : 'Edit product';
		$cancelModelId = (int) ($values['id_model'] ?? 0);

		$this->app->render('modal', [
			'title' => $title . ' — MyConverse',
			'page' => 'product/form',
			'formTitle' => $title,
			'submitLabel' => $productId === null ? 'Create product' : 'Save changes',
			'action' => $productId === null ? '/products' : '/products/' . $productId,
			'productId' => $productId,
			'values' => $values,
			'errors' => $errors,
			'models' => (new ProductModel($db))->findAll(),
			'colors' => (new Color($db))->findAll(),
			'cancelUrl' => $cancelModelId > 0 ? '/products/model/' . $cancelModelId : '/products',
		]);
	}

	private function isValidImagePath(string $value): bool {
		return $value === ''
			|| (str_starts_with($value, '/')
				&& !str_starts_with($value, '//')
				&& preg_match('/[\x00-\x20]/', $value) !== 1);
	}

	private function notFound() {
		$this->app->response()->status(404);
		$this->app->render('modal', [
			'title' => 'Page not found — MyConverse',
			'page' => 'page_error',
		]);
	}
}
