<?php

class Category {

    private $conn;
    private $table = "categories";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create Category
    public function create($name, $description) {

        $query = "INSERT INTO " . $this->table . " 
                  (name, description) 
                  VALUES (:name, :description)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":description", $description);

        return $stmt->execute();
    }

    // List Categories
    public function getAll() {

        $query = "SELECT * FROM " . $this->table . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
