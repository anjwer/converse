<?php

namespace app\controllers;

use app\models\Color;
use app\models\Category;
use app\models\Model;
use app\models\Product;
use flight\Engine;
use RuntimeException;

use PDO;
class ModelController {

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
            'categories' => $db->query('SELECT id, label FROM category ORDER BY label')->fetchAll(PDO::FETCH_OBJ),
            'models' => $db->query('SELECT id, label FROM model ORDER BY label')->fetchAll(PDO::FETCH_OBJ),
            'colors' => $db->query('SELECT id, label FROM color ORDER BY label')->fetchAll(PDO::FETCH_OBJ),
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

     // Construit la requête selon les filtres et le tri
    private function findProducts(PDO $db, array $f): array {
        $where = [];
        $params = [];

        if ($f['search'] !== '') {
            $where[] = 'm.label LIKE :search';
            $params[':search'] = '%' . $f['search'] . '%';
        }
        if ($f['categorie'] !== '') {
            $where[] = 'c.id = :categorie';
            $params[':categorie'] = $f['categorie'];
        }
        if ($f['modele'] !== '') {
            $where[] = 'm.id = :modele';
            $params[':modele'] = $f['modele'];
        }
        if ($f['top_type'] !== '') {
            $where[] = 'm.top_type = :top_type';
            $params[':top_type'] = $f['top_type'];
        }
        if ($f['couleur'] !== '') {
            $where[] = 'col.id = :couleur';
            $params[':couleur'] = $f['couleur'];
        }
        if ($f['taille'] !== '') {
            $where[] = 'p.size = :taille';
            $params[':taille'] = $f['taille'];
        }
        if ($f['prix_max'] !== '') {
            $where[] = 'p.price <= :prix_max';
            $params[':prix_max'] = $f['prix_max'];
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

    // Lit les filtres depuis l'URL (chaînes, vides si absents)
    private function filters(): array {
        $keys = ['search', 'categorie', 'modele', 'top_type', 'couleur', 'taille', 'prix_max', 'sort'];
        $filters = [];
        foreach ($keys as $key) {
            $filters[$key] = isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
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
}