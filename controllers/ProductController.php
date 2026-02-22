<?php

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class ProductController {

    private $db;
    private $product;
    

    public function __construct($db) {
        $this->db = $db;
        $this->product = new Product($db);
    }

    // Admin Only - Create Product
    public function createProduct() {

        $user = AuthMiddleware::verifyToken();

        if ($user->role !== 'admin') {
            echo json_encode(["message" => "Forbidden - Admins only"]);
            exit;
        }

        // Required fields
        $category_id = $_POST['category_id'] ?? null;
        $name        = $_POST['name'] ?? null;
        $description = $_POST['description'] ?? null;
        $price       = $_POST['price'] ?? null;
        $stock       = $_POST['stock'] ?? 0;

        if (!$category_id || !$name || !$price) {
            echo json_encode(["message" => "Category, Name and Price are required"]);
            exit;
        }

        // Image upload handling
        $imagePath = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {

            $uploadDir = "uploads/products/";

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $filename = time() . '_' . preg_replace('/\s+/', '_', $_FILES['image']['name']);
            $targetFile = $uploadDir . $filename;

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
                $imagePath = $targetFile;
            }
        }

        if ($this->product->create($category_id, $name, $description, $price, $stock, $imagePath)) {
            echo json_encode(["message" => "Product created successfully"]);
        } else {
            echo json_encode(["message" => "Failed to create product"]);
        }
    }

    // Public - List Products
    public function listProducts()
    {
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 10;
        $search = $_GET['search'] ?? null;
        $sort = $_GET['sort'] ?? 'p.id';
        $order = $_GET['order'] ?? 'DESC';

        $offset = ($page - 1) * $limit;

        $allowedSortFields = ['p.id', 'p.price', 'p.name', 'p.created_at'];
        if(!in_array($sort, $allowedSortFields)){
            $sort = 'p.id';
        }

        $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

        $where = "WHERE p.status = 'active'";
        $params = [];

        if($search){
            $where .= " AND (p.name LIKE :search OR p.description LIKE :search)";
            $params[':search'] = "%$search%";
        }

        // TOTAL COUNT
        $countQuery = "SELECT COUNT(*) as total FROM products p $where";
        $countStmt = $this->db->prepare($countQuery);

        foreach($params as $key => $value){
            $countStmt->bindValue($key, $value);
        }

        $countStmt->execute();
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        // MAIN QUERY
        $query = "SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                $where
                ORDER BY $sort $order
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);

        foreach($params as $key => $value){
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "message" => "Products fetched successfully",
            "page" => (int)$page,
            "limit" => (int)$limit,
            "total" => (int)$total,
            "total_pages" => ceil($total / $limit),
            "data" => $products
        ]);
    }

    public function updateProduct()
    {
        $user = AuthMiddleware::verifyToken();

        $id = $_POST['id'] ?? null;

        if (!$id) {
            echo json_encode(["message" => "Product ID required"]);
            return;
        }

        $fields = [];
        $params = [];

        if (isset($_POST['name']) && $_POST['name'] !== '') {
            $fields[] = "name = :name";
            $params[':name'] = $_POST['name'];
        }

        if (isset($_POST['description'])) {
            $fields[] = "description = :description";
            $params[':description'] = $_POST['description'];
        }

        if (isset($_POST['price']) && $_POST['price'] !== '') {
            $fields[] = "price = :price";
            $params[':price'] = $_POST['price'];
        }

        if (isset($_POST['stock']) && $_POST['stock'] !== '') {
            $fields[] = "stock = :stock";
            $params[':stock'] = $_POST['stock'];
        }

        if (isset($_POST['category_id']) && $_POST['category_id'] !== '') {
            $fields[] = "category_id = :category_id";
            $params[':category_id'] = $_POST['category_id'];
        }

        if (empty($fields)) {
            echo json_encode(["message" => "No fields to update"]);
            return;
        }

        $query = "UPDATE products SET " . implode(", ", $fields) . ", updated_at = NOW() WHERE id = :id";

        $stmt = $this->db->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':id', $id);

        if ($stmt->execute()) {
            echo json_encode(["message" => "Product updated successfully"]);
        } else {
            echo json_encode(["message" => "Product update failed"]);
        }
    }

    public function deleteProduct()
    {
        $user = AuthMiddleware::verifyToken();

        $id = $_POST['id'] ?? null;

        if(!$id){
            echo json_encode(["message" => "Product ID required"]);
            return;
        }

        $query = "UPDATE products 
                SET status = 'inactive', updated_at = NOW() 
                WHERE id = :id";

        $stmt = $this->db ->prepare($query);
        $stmt->bindParam(':id', $id);

        if($stmt->execute()){
            echo json_encode(["message" => "Product deleted successfully"]);
        } else {
            echo json_encode(["message" => "Delete failed"]);
        }
    }

    public function restoreProduct()
    {
        $user = AuthMiddleware::verifyToken();

        $id = $_POST['id'] ?? null;

        if(!$id){
            echo json_encode(["message" => "Product ID required"]);
            return;
        }

        $query = "UPDATE products 
                SET status = 'active', updated_at = NOW() 
                WHERE id = :id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);

        if($stmt->execute()){
            echo json_encode(["message" => "Product restored successfully"]);
        } else {
            echo json_encode(["message" => "Restore failed"]);
        }
    }

}