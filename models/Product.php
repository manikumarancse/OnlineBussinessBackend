<?php

class Product {

    private $conn;
    private $table = "products";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create Product
    public function create($category_id, $name, $description, $price, $stock, $image) {

        $query = "INSERT INTO " . $this->table . "
                  (category_id, name, description, price, stock, image)
                  VALUES (:category_id, :name, :description, :price, :stock, :image)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":category_id", $category_id);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":stock", $stock);
        $stmt->bindParam(":image", $image);

        return $stmt->execute();
    }

    // List All Products (Public)
    public function getAll() {

        $query = "SELECT p.*, c.name AS category_name
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get Products By Category
    public function getByCategory($category_id) {

        $query = "SELECT p.*, c.name AS category_name
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.category_id = :category_id
                  ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}