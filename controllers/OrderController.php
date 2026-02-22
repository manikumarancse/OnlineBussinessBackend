<?php

require_once 'middleware/AuthMiddleware.php';

class OrderController {

    private $db;

    public function __construct($db){
        $this->db = $db;
    }

    public function placeOrder()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $this->db->beginTransaction();

        try {

            // Get active cart
            $cartQuery = $this->db->prepare("SELECT id FROM carts WHERE user_id = :user_id AND status = 'active' LIMIT 1");
            $cartQuery->bindParam(':user_id', $user_id);
            $cartQuery->execute();
            $cart = $cartQuery->fetch(PDO::FETCH_ASSOC);

            if (!$cart) {
                echo json_encode(["message" => "No active cart"]);
                return;
            }

            $cart_id = $cart['id'];

            // Get cart items with product stock
            $itemsQuery = $this->db->prepare("
                SELECT ci.*, p.stock 
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                WHERE ci.cart_id = :cart_id
            ");
            $itemsQuery->bindParam(':cart_id', $cart_id);
            $itemsQuery->execute();
            $items = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                echo json_encode(["message" => "Cart is empty"]);
                return;
            }

            $total = 0;

            foreach ($items as $item) {

                if ($item['stock'] < $item['quantity']) {
                    throw new Exception("Insufficient stock for product ID: " . $item['product_id']);
                }

                $total += $item['quantity'] * $item['price'];
            }

            // Create order
            $orderInsert = $this->db->prepare("INSERT INTO orders (user_id, total_amount) VALUES (:user_id, :total)");
            $orderInsert->bindParam(':user_id', $user_id);
            $orderInsert->bindParam(':total', $total);
            $orderInsert->execute();

            $order_id = $this->db->lastInsertId();

            foreach ($items as $item) {

                $subtotal = $item['quantity'] * $item['price'];

                // Insert order item
                $insertItem = $this->db->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price, subtotal)
                    VALUES (:order_id, :product_id, :quantity, :price, :subtotal)
                ");
                $insertItem->bindParam(':order_id', $order_id);
                $insertItem->bindParam(':product_id', $item['product_id']);
                $insertItem->bindParam(':quantity', $item['quantity']);
                $insertItem->bindParam(':price', $item['price']);
                $insertItem->bindParam(':subtotal', $subtotal);
                $insertItem->execute();

                // Reduce stock
                $updateStock = $this->db->prepare("
                    UPDATE products 
                    SET stock = stock - :quantity 
                    WHERE id = :product_id
                ");
                $updateStock->bindParam(':quantity', $item['quantity']);
                $updateStock->bindParam(':product_id', $item['product_id']);
                $updateStock->execute();
            }

            // Mark cart as ordered
            $updateCart = $this->db->prepare("UPDATE carts SET status = 'ordered' WHERE id = :cart_id");
            $updateCart->bindParam(':cart_id', $cart_id);
            $updateCart->execute();

            $this->db->commit();

            echo json_encode([
                "message" => "Order placed successfully",
                "order_id" => $order_id,
                "total_amount" => $total
            ]);

        } catch (Exception $e) {

            $this->db->rollBack();

            echo json_encode([
                "message" => "Order failed",
                "error" => $e->getMessage()
            ]);
        }
    }

    public function myOrders()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $query = "SELECT * FROM orders WHERE user_id = :user_id ORDER BY id DESC";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "message" => "Orders fetched successfully",
            "data" => $orders
        ]);
    }

    public function orderDetails()
    {
        $user = AuthMiddleware::verifyToken();
        $user_id = $user->id;

        $order_id = $_GET['order_id'] ?? null;

        if (!$order_id) {
            echo json_encode(["message" => "Order ID required"]);
            return;
        }

        // Verify order belongs to user
        $checkOrder = $this->db->prepare("
            SELECT * FROM orders 
            WHERE id = :order_id AND user_id = :user_id
        ");
        $checkOrder->bindParam(':order_id', $order_id);
        $checkOrder->bindParam(':user_id', $user_id);
        $checkOrder->execute();

        $order = $checkOrder->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            echo json_encode(["message" => "Order not found"]);
            return;
        }

        $itemsQuery = $this->db->prepare("
            SELECT oi.*, p.name, p.image
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = :order_id
        ");
        $itemsQuery->bindParam(':order_id', $order_id);
        $itemsQuery->execute();

        $items = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "message" => "Order details fetched successfully",
            "order" => $order,
            "items" => $items
        ]);
    }

}