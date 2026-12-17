<?php
namespace app\models;

use PDO;
use PDOStatement;

class Product
{
    // Jointure commune à toutes les lectures de variantes actives
    private const BASE_SELECT = 'SELECT p.id, p.size, p.price, p.stock, p.image_url, p.description,
        m.id AS id_model, m.label AS model_name, m.top_type, c.label AS category, co.label AS color
        FROM product p
        JOIN model m ON m.id = p.id_model
        JOIN category c ON c.id = m.id_category
        JOIN color co ON co.id = p.id_color
        WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL AND c.deleted_at IS NULL';

    private PDO $db;

    public ?int $id = null;
    public int $id_model = 0;
    public float $size = 0.0;
    public int $id_color = 0;
    public ?string $description = null;
    public float $price = 0.0;
    public int $stock = 0;
    public ?string $image_url = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ---------- Lectures ----------

    // Ligne brute de product, utilisée par le formulaire d'édition
    public function findById(int $id): ?array
    {
        return $this->one('SELECT * FROM product WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    // Variante avec son modèle, sa catégorie et sa couleur (page détail)
    public function findDetail(int $id): ?array
    {
        return $this->one(self::BASE_SELECT . ' AND p.id = ?', [$id]);
    }

    // Variantes disponibles pour la création de commande.
    public function findOrderVariants(): array
    {
        return $this->all('SELECT p.id, p.size, p.price, p.stock, m.label AS model_name, co.label AS color_name
            FROM product p JOIN model m ON m.id = p.id_model
            JOIN category c ON c.id = m.id_category JOIN color co ON co.id = p.id_color
            WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL AND c.deleted_at IS NULL
            ORDER BY m.label, p.size, co.label');
    }

    // Liste des variantes filtrées. Le contrôleur fournit toujours toutes les clés de $f.
    public function search(array $f): array
    {
        $orders = [
            'price-asc' => 'p.price ASC',
            'price-desc' => 'p.price DESC',
        ];
        $order = $orders[$f['sort']] ?? 'm.label, p.size';

        [$where, $params] = $this->conditions($f);

        return $this->all(self::BASE_SELECT . $where . ' ORDER BY ' . $order, $params);
    }

    // Options des filtres de la liste admin
    public function findFilterOptions(): array
    {
        return [
            'categories' => $this->all('SELECT id, label FROM category WHERE deleted_at IS NULL ORDER BY label'),
            'models' => $this->all('SELECT id, label FROM model WHERE deleted_at IS NULL ORDER BY label'),
            'colors' => $this->all('SELECT id, label FROM color ORDER BY label'),
            'sizes' => $this->exec('SELECT DISTINCT size FROM product WHERE deleted_at IS NULL ORDER BY size')
                ->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    // Options du formulaire produit
    public function findFormOptions(): array
    {
        return [
            'models' => $this->all('SELECT id, label, top_type FROM model WHERE deleted_at IS NULL ORDER BY label'),
            'colors' => $this->all('SELECT id, label FROM color ORDER BY label'),
        ];
    }

    // Vrai si une autre variante active a déjà ce modèle, cette taille et cette couleur
    public function variantExists(int $modelId, float $size, int $colorId, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM product
                WHERE deleted_at IS NULL AND id_model = ? AND size = ? AND id_color = ? AND id != ?';

        return $this->one($sql, [$modelId, $size, $colorId, $exceptId ?? 0]) !== null;
    }

    // ---------- Validation ----------

    // Renvoie [$values, $errors]
    public function validate(array $input, ?int $exceptId = null): array
    {
        $v = [
            'id_model' => trim((string) ($input['id_model'] ?? '')),
            'size' => trim((string) ($input['size'] ?? '')),
            'id_color' => trim((string) ($input['id_color'] ?? '')),
            'price' => trim((string) ($input['price'] ?? '')),
            'stock' => trim((string) ($input['stock'] ?? '0')),
            'description' => trim((string) ($input['description'] ?? '')),
            'image_url' => trim((string) ($input['image_url'] ?? '')),
        ];

        $errors = [];

        if (!$this->exists('model', $v['id_model'])) {
            $errors['id_model'] = 'Please select a valid model.';
        }
        if (!is_numeric($v['size']) || $v['size'] < 0.5 || $v['size'] > 100) {
            $errors['size'] = 'Size must be between 0.5 and 100.';
        }
        if (!$this->exists('color', $v['id_color'])) {
            $errors['id_color'] = 'Please select a valid color.';
        }
        if (!is_numeric($v['price']) || $v['price'] < 0 || $v['price'] > 100000) {
            $errors['price'] = 'Price must be between 0 and 100,000.';
        }
        if (preg_match('/^\d+$/', $v['stock']) !== 1) {
            $errors['stock'] = 'Stock must be a whole number (0 or more).';
        }
        if (mb_strlen($v['description']) > 2000) {
            $errors['description'] = 'Description must be 2000 characters or fewer.';
        }
        if ($v['image_url'] !== '') {
            if (mb_strlen($v['image_url']) > 2048) {
                $errors['image_url'] = 'Image path must be 2048 characters or fewer.';
            } elseif (!str_starts_with($v['image_url'], '/') || str_starts_with($v['image_url'], '//')) {
                $errors['image_url'] = 'Image path must start with "/" (e.g. /assets/image/product.jpg).';
            }
        }

        // L'unicité n'a de sens que si modèle, taille et couleur sont valides
        $checkUnique = !isset($errors['id_model']) && !isset($errors['size']) && !isset($errors['id_color']);
        if ($checkUnique && $this->variantExists((int) $v['id_model'], (float) $v['size'], (int) $v['id_color'], $exceptId)) {
            $errors['variant'] = 'A product with this model, size, and color already exists.';
        }

        return [$v, $errors];
    }

    // ---------- Écriture ----------

    // Remplit l'objet à partir des valeurs déjà validées
    public function fill(array $v): void
    {
        $this->id_model = (int) $v['id_model'];
        $this->size = (float) $v['size'];
        $this->id_color = (int) $v['id_color'];
        $this->price = (float) $v['price'];
        $this->stock = (int) $v['stock'];
        $this->description = $v['description'] === '' ? null : $v['description'];
        $this->image_url = $v['image_url'] === '' ? null : $v['image_url'];
    }

    // INSERT si id est null, sinon UPDATE
    public function save(): void
    {
        $values = [
            $this->id_model, $this->size, $this->id_color, $this->description,
            $this->price, $this->stock, $this->image_url,
        ];

        if ($this->id === null) {
            $this->exec(
                'INSERT INTO product (id_model, size, id_color, description, price, stock, image_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                $values
            );
            $this->id = (int) $this->db->lastInsertId();
            return;
        }

        $this->exec(
            'UPDATE product SET id_model = ?, size = ?, id_color = ?, description = ?,
                    price = ?, stock = ?, image_url = ?
             WHERE id = ?',
            array_merge($values, [$this->id])
        );
    }

    // Suppression logique (corbeille)
    public function softDelete(): bool
    {
        return $this->exec(
            "UPDATE product SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL",
            [$this->id]
        )->rowCount() === 1;
    }

    // Suppression physique
    public function forceDelete(): bool
    {
        return $this->exec('DELETE FROM product WHERE id = ?', [$this->id])->rowCount() === 1;
    }

    // ---------- Outils privés ----------

    // Ajoute une condition pour chaque filtre renseigné
    private function conditions(array $f): array
    {
        $where = '';
        $params = [];

        $simpleFilters = [
            'category' => 'c.id = ?',
            'model' => 'm.id = ?',
            'top_type' => 'm.top_type = ?',
            'color' => 'co.id = ?',
            'size' => 'p.size = ?',
            'max_price' => 'p.price <= ?',
        ];

        foreach ($simpleFilters as $key => $condition) {
            if ($f[$key] !== '') {
                $where .= ' AND ' . $condition;
                $params[] = $f[$key];
            }
        }

        if ($f['search'] !== '') {
            $where .= ' AND m.label LIKE ?';
            $params[] = '%' . $f['search'] . '%';
        }

        if ($f['stock_low']) {
            $where .= ' AND p.stock < ?';
            $params[] = $this->lowStockThreshold();
        }

        return [$where, $params];
    }

    private function lowStockThreshold(): int
    {
        $row = $this->one('SELECT low_stock_threshold FROM alert WHERE id = 1');
        return $row ? (int) $row['low_stock_threshold'] : 0;
    }

    // Vrai si l'id existe (model : seulement les actifs ; color : pas de suppression logique)
    private function exists(string $table, string $value): bool
    {
        $notDeleted = $table === 'model' ? ' AND deleted_at IS NULL' : '';

        return $this->one("SELECT 1 FROM $table WHERE id = ?$notDeleted", [(int) $value]) !== null;
    }

    private function exec(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private function all(string $sql, array $params = []): array
    {
        return $this->exec($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function one(string $sql, array $params = []): ?array
    {
        $row = $this->exec($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }
}
