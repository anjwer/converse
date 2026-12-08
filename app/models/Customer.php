<?php
namespace app\models;

use PDO;

class Customer {

  private $db;
  public $id;
  public $name;
  public $contact;
  public $email;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, name, contact, email FROM customer ORDER BY name');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, name, contact, email FROM customer WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);
    return $stmt->fetch();
  }

  public function findByEmail(string $email) {
    $stmt = $this->db->prepare('SELECT id, name, contact, email FROM customer WHERE email = ?');
    $stmt->execute([$email]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);
    return $stmt->fetch();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO customer (name, contact, email) VALUES (?, ?, ?)');
    $ok = $stmt->execute([$this->name, $this->contact, $this->email]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE customer SET name = ?, contact = ?, email = ? WHERE id = ?');
    return $stmt->execute([$this->name, $this->contact, $this->email, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM customer WHERE id = ?');
    return $stmt->execute([$this->id]);
  }
}