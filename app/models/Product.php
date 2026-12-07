<?php
namespace app\models;

use PDO;

class Product {

  private $db;
  public $id;
  public $id_model;
  public $size;
  public $id_color;
  public $description;
  public $price;
  public $image_url;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, id_model, size, id_color, description, price, image_url FROM product ORDER BY id');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Product::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, id_model, size, id_color, description, price, image_url FROM product WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Product::class, [$this->db]);
    return $stmt->fetch();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO product (id_model, size, id_color, description, price, image_url) VALUES (?, ?, ?, ?, ?, ?)');
    $ok = $stmt->execute([$this->id_model, $this->size, $this->id_color, $this->description, $this->price, $this->image_url]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE product SET id_model = ?, size = ?, id_color = ?, description = ?, price = ?, image_url = ? WHERE id = ?');
    return $stmt->execute([$this->id_model, $this->size, $this->id_color, $this->description, $this->price, $this->image_url, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM product WHERE id = ?');
    return $stmt->execute([$this->id]);
  }
}