<?php

namespace app\controllers;

use app\models\Category;
use app\models\Color;
use app\models\Model as ProductModel;
use app\models\Product;
use flight\Engine;

class ProductController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index() {
		$db = $this->app->db();
		$productModel = new Product($db);

		$this->app->render('modal', [
			'title' => 'Products — MyConverse',
			'page' => 'product/list',
			'catalog' => $productModel->catalog($_GET),
			'models' => (new ProductModel($db))->findAll(),
			'categories' => (new Category($db))->findAll(),
			'colors' => (new Color($db))->findAll(),
			'sizes' => $productModel->findAvailableSizes(),
		]);
	}

	public function catalog() {
		$this->app->json((new Product($this->app->db()))->catalog($_GET));
	}

	public function show($id) {
		$productModel = new Product($this->app->db());
		$product = $productModel->findModelDetails((int) $id);
		$variants = $product ? $productModel->findVariantsByModel((int) $id) : [];

		if (!$product || !$variants) {
			$this->notFound();
			return;
		}

		$this->app->render('modal', [
			'title' => $product['model_name'] . ' — MyConverse',
			'page' => 'product/detail',
			'product' => $product,
			'variants' => $variants,
			'relatedProducts' => $productModel->findRelatedModels((int) $id),
		]);
	}

	public function createForm() {
		$this->renderForm('Add product', 'Create product', [], [], null);
	}

	public function editForm($id) {
		$product = (new Product($this->app->db()))->findById((int) $id);
		if (!$product) {
			$this->notFound();
			return;
		}

		$values = [
			'id_model' => $product->id_model,
			'size' => $product->size,
			'id_color' => $product->id_color,
			'description' => $product->description,
			'price' => $product->price,
			'image_url' => $product->image_url,
		];
		$this->renderForm('Edit product', 'Save changes', $values, [], (int) $id);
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
		$existing = $productId !== null ? $productModel->findById($productId) : null;

		if ($productId !== null && !$existing) {
			$this->notFound();
			return;
		}

		$values = [
			'id_model' => $this->postValue('id_model'),
			'size' => $this->postValue('size'),
			'id_color' => $this->postValue('id_color'),
			'description' => $this->postValue('description'),
			'price' => $this->postValue('price'),
			'image_url' => $this->postValue('image_url'),
		];
		$errors = [];

		$modelId = filter_var($values['id_model'], FILTER_VALIDATE_INT);
		$colorId = filter_var($values['id_color'], FILTER_VALIDATE_INT);
		$size = is_numeric($values['size']) ? (float) $values['size'] : 0;
		$price = is_numeric($values['price']) ? (float) $values['price'] : -1;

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
			$this->renderForm(
				$productId === null ? 'Add product' : 'Edit product',
				$productId === null ? 'Create product' : 'Save changes',
				$values,
				$errors,
				$productId
			);
			return;
		}

		$product = $existing ?: new Product($db);
		$product->id_model = $modelId;
		$product->size = $size;
		$product->id_color = $colorId;
		$product->description = $values['description'];
		$product->price = $price;
		$product->image_url = $values['image_url'] !== '' ? $values['image_url'] : null;
		if ($productId !== null) {
			$product->id = $productId;
			$product->update();
		} else {
			$product->create();
		}

		$this->app->redirect('/products/model/' . $modelId);
	}

	private function renderForm(string $title, string $submitLabel, array $values, array $errors, ?int $productId) {
		$db = $this->app->db();
		$action = $productId === null ? '/products' : '/products/' . $productId;
		$cancelModelId = isset($values['id_model']) ? (int) $values['id_model'] : 0;

		$this->app->render('modal', [
			'title' => $title . ' — MyConverse',
			'page' => 'product/form',
			'formTitle' => $title,
			'submitLabel' => $submitLabel,
			'action' => $action,
			'productId' => $productId,
			'values' => $values,
			'errors' => $errors,
			'models' => (new ProductModel($db))->findAll(),
			'colors' => (new Color($db))->findAll(),
			'cancelUrl' => $cancelModelId > 0 ? '/products/model/' . $cancelModelId : '/products',
		]);
	}

	private function postValue(string $key): string {
		return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
	}

	private function isValidImagePath(string $value): bool {
		return $value === ''
			|| (substr($value, 0, 1) === '/'
				&& substr($value, 0, 2) !== '//'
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
