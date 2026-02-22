<?php

require_once 'middleware/AuthMiddleware.php';

class CartController {

    private $db;

    public function __construct($db){
        $this->db = $db;
    }

    public function addToCart()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $product_id = $_POST['product_id'] ?? null;
        $quantity = $_POST['quantity'] ?? 1;

        if(!$product_id){
            echo json_encode(["message" => "Product ID required"]);
            return;
        }

        // Get active cart
        $cartQuery = $this->db->prepare("SELECT id FROM carts WHERE user_id = :user_id AND status = 'active' LIMIT 1");
        $cartQuery->bindParam(':user_id', $user_id);
        $cartQuery->execute();
        $cart = $cartQuery->fetch(PDO::FETCH_ASSOC);

        if(!$cart){
            $createCart = $this->db->prepare("INSERT INTO carts (user_id) VALUES (:user_id)");
            $createCart->bindParam(':user_id', $user_id);
            $createCart->execute();
            $cart_id = $this->db->lastInsertId();
        } else {
            $cart_id = $cart['id'];
        }

        // Get product price
        $productQuery = $this->db->prepare("SELECT price FROM products WHERE id = :product_id AND status = 'active'");
        $productQuery->bindParam(':product_id', $product_id);
        $productQuery->execute();
        $product = $productQuery->fetch(PDO::FETCH_ASSOC);

        if(!$product){
            echo json_encode(["message" => "Invalid product"]);
            return;
        }

        $price = $product['price'];

        // Check if product already in cart
        $checkItem = $this->db->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id");
        $checkItem->bindParam(':cart_id', $cart_id);
        $checkItem->bindParam(':product_id', $product_id);
        $checkItem->execute();
        $existing = $checkItem->fetch(PDO::FETCH_ASSOC);

        if($existing){
            $newQty = $existing['quantity'] + $quantity;
            $updateQty = $this->db->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
            $updateQty->bindParam(':qty', $newQty);
            $updateQty->bindParam(':id', $existing['id']);
            $updateQty->execute();
        } else {
            $insertItem = $this->db->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, price) VALUES (:cart_id, :product_id, :quantity, :price)");
            $insertItem->bindParam(':cart_id', $cart_id);
            $insertItem->bindParam(':product_id', $product_id);
            $insertItem->bindParam(':quantity', $quantity);
            $insertItem->bindParam(':price', $price);
            $insertItem->execute();
        }

        echo json_encode(["message" => "Product added to cart"]);
    }


    public function viewCart()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $query = "SELECT 
                    ci.id,
                    p.name,
                    p.image,
                    ci.quantity,
                    ci.price,
                    (ci.quantity * ci.price) as subtotal
                FROM carts c
                JOIN cart_items ci ON c.id = ci.cart_id
                JOIN products p ON ci.product_id = p.id
                WHERE c.user_id = :user_id AND c.status = 'active'";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = array_sum(array_column($items, 'subtotal'));

        echo json_encode([
            "message" => "Cart fetched successfully",
            "items" => $items,
            "total" => $total
        ]);
    }


    public function updateCartQuantity()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $item_id = $_POST['item_id'] ?? null;
        $quantity = $_POST['quantity'] ?? null;

        if(!$item_id || !$quantity || $quantity <= 0){
            echo json_encode(["message" => "Valid item_id and quantity required"]);
            return;
        }

        $query = "UPDATE cart_items ci
                JOIN carts c ON ci.cart_id = c.id
                SET ci.quantity = :quantity
                WHERE ci.id = :item_id
                AND c.user_id = :user_id
                AND c.status = 'active'";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':item_id', $item_id);
        $stmt->bindParam(':user_id', $user_id);

        if($stmt->execute()){
            echo json_encode(["message" => "Cart updated successfully"]);
        } else {
            echo json_encode(["message" => "Update failed"]);
        }
    }

    public function removeFromCart()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $item_id = $_POST['item_id'] ?? null;

        if(!$item_id){
            echo json_encode(["message" => "Item ID required"]);
            return;
        }

        $query = "DELETE ci FROM cart_items ci
                JOIN carts c ON ci.cart_id = c.id
                WHERE ci.id = :item_id
                AND c.user_id = :user_id
                AND c.status = 'active'";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':item_id', $item_id);
        $stmt->bindParam(':user_id', $user_id);

        if($stmt->execute()){
            echo json_encode(["message" => "Item removed successfully"]);
        } else {
            echo json_encode(["message" => "Remove failed"]);
        }
    }

}