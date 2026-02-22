<?php

require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class CategoryController {

    private $db;
    private $category;

    public function __construct($db) {
        $this->db = $db;
        $this->category = new Category($db);
    }

    // Admin Only - Create Category
    public function createCategory() {

        $user = AuthMiddleware::verifyToken();

        // Role check
        if ($user->role !== 'admin') {
            echo json_encode(["message" => "Forbidden - Admins only"]);
            exit;
        }

        $data = json_decode(file_get_contents("php://input"));

        if (!isset($data->name) || empty($data->name)) {
            echo json_encode(["message" => "Category name is required"]);
            exit;
        }

        $name = $data->name;
        $description = $data->description ?? null;

        if ($this->category->create($name, $description)) {
            echo json_encode(["message" => "Category created successfully"]);
        } else {
            echo json_encode(["message" => "Failed to create category"]);
        }
    }

    // Public - List Categories
    public function listCategories() {

        $categories = $this->category->getAll();

        echo json_encode([
            "message" => "Categories fetched successfully",
            "data" => $categories
        ]);
    }
}
