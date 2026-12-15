<?php
namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Product;

class ProductController
{
    protected $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    // ---------- Pages publiques ----------

    public function index(): void
    {
        $filters = $this->filters();

        $this->app->render('modal', array_merge([
            'title' => 'Products — MyKonversa',
            'page' => 'product/list',
            'products' => $this->product()->search($filters),
            'filters' => $filters,
        ], $this->product()->findFilterOptions()));
    }

    public function catalog(): void
    {
        $this->app->json($this->product()->search($this->filters()));
    }

    public function show($id): void
    {
        $product = $this->product()->findDetail((int) $id);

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

    // ---------- Formulaires ----------

    public function createForm(): void
    {
        $modelId = isset($_GET['id_model']) ? (int) $_GET['id_model'] : '';
        $this->renderForm(['id_model' => $modelId], [], null);
    }

    public function editForm($id): void
    {
        $values = $this->product()->findById((int) $id);

        if (!$values) {
            $this->notFound();
            return;
        }

        $this->renderForm($values, [], (int) $id);
    }

    // ---------- Enregistrement ----------

    public function store(): void
    {
        $this->saveProduct(null);
    }

    public function update($id): void
    {
        $this->saveProduct((int) $id);
    }

    public function delete($id): void
    {
        if (!Auth::verifyCsrf()) {
            Auth::flash('error', 'Your session expired. Please try again.');
            $this->app->redirect('/products');
            return;
        }

        $productId = (int) $id;
        $product = $this->product();

        if (!$product->findById($productId)) {
            $this->notFound();
            return;
        }

        // La décision de suppression définitive appartient au contrôleur
        $product->id = $productId;
        $isPermanent = Auth::role() === Auth::ROLE_ADMIN;
        $deleted = $isPermanent ? $product->forceDelete() : $product->softDelete();

        if (!$deleted) {
            Auth::flash('error', 'This product is no longer available.');
            $this->app->redirect('/products');
            return;
        }

        Audit::log(
            $isPermanent ? 'product.permanent_delete' : 'product.soft_delete',
            'product',
            $productId
        );
        Auth::flash('success', $isPermanent ? 'Product permanently deleted.' : 'Product moved to trash.');
        $this->app->redirect('/products');
    }

    // ---------- Outils privés ----------

    private function saveProduct(?int $productId): void
    {
        $formUrl = $productId === null ? '/products/create' : '/products/' . $productId . '/edit';

        if (!Auth::verifyCsrf()) {
            Auth::flash('error', 'Your session expired. Please try again.');
            $this->app->redirect($formUrl);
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

        $product = $this->product();

        if ($productId !== null && !$product->findById($productId)) {
            $this->notFound();
            return;
        }

        [$values, $errors] = $product->validate($_POST, $productId);
        if ($errors) {
            $this->renderForm($values, $errors, $productId);
            return;
        }

        $product->id = $productId;
        $product->fill($values);
        $product->save();

        if ($productId === null) {
            Auth::completeSubmissionKey('product.create', $submissionKey, '/products/' . $product->id);
            Auth::flash('success', 'Product created.');
        } else {
            Auth::flash('success', 'Product updated.');
        }

        $this->app->redirect('/products/' . $product->id);
    }

    private function renderForm(array $values, array $errors, ?int $productId): void
    {
        if ($errors) {
            $this->app->response()->status(422);
        }

        $isEdit = $productId !== null;

        $this->app->render('modal', array_merge([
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
        ], $this->product()->findFormOptions()));
    }

    // Lit les filtres de la liste : clés anglaises, anciennes clés françaises acceptées en secours
    private function filters(): array
    {
        $names = [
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
        foreach ($names as $key => $legacyKey) {
            $value = '';
            if (isset($_GET[$key]) && is_string($_GET[$key])) {
                $value = $_GET[$key];
            } elseif (isset($_GET[$legacyKey]) && is_string($_GET[$legacyKey])) {
                $value = $_GET[$legacyKey];
            }
            $filters[$key] = trim($value);
        }

        $filters['stock_low'] = isset($_GET['stock_low']) && $_GET['stock_low'] === '1';

        return $filters;
    }

    private function product(): Product
    {
        return new Product($this->app->db());
    }

    private function notFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('modal', [
            'title' => 'Page not found — MyKonversa',
            'page' => 'page_error',
        ]);
    }
}