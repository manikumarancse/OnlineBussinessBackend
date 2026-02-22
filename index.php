<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once 'middleware/AuthMiddleware.php';
require_once 'vendor/autoload.php';
require_once 'config/database.php';
require_once 'controllers/AuthController.php';
require_once 'controllers/CategoryController.php';
require_once 'controllers/ProductController.php';
require_once 'controllers/CartController.php';
require_once 'controllers/OrderController.php';

$database = new Database();
$db = $database->connect();

$auth = new AuthController($db);
$category = new CategoryController($db);
$product = new ProductController($db);
$cart = new CartController($db);
$order = new OrderController($db);

$action = $_GET['action'] ?? '';

if($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $auth->register();
}
elseif($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $auth->login();
}
elseif($action === 'profile' && $_SERVER['REQUEST_METHOD'] === 'GET'){

    $user = AuthMiddleware::verifyToken();

    echo json_encode([
        "message" => "Access Granted",
        "user" => $user
    ]);
}
elseif($action === 'create_category' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $category->createCategory();
}
elseif($action === 'list_categories' && $_SERVER['REQUEST_METHOD'] === 'GET'){
    $category->listCategories();
}
elseif($action === 'create_product' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $product->createProduct();
}
elseif($action === 'list_products' && $_SERVER['REQUEST_METHOD'] === 'GET'){
    $product->listProducts();
}
elseif($action === 'update_product' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $product->updateProduct();
}
elseif($action === 'delete_product' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $product->deleteProduct();
}
elseif($action === 'restore_product' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $product->restoreProduct();
}
elseif($action === 'add_to_cart' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $cart->addToCart();
}
elseif($action === 'view_cart' && $_SERVER['REQUEST_METHOD'] === 'GET'){
    $cart->viewCart();
}
elseif($action === 'update_cart_quantity' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $cart->updateCartQuantity();
}
elseif($action === 'remove_from_cart' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $cart->removeFromCart();
}
elseif($action === 'place_order' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $order->placeOrder();
}
elseif($action === 'my_orders' && $_SERVER['REQUEST_METHOD'] === 'GET'){
    $order->myOrders();
}
elseif($action === 'order_details' && $_SERVER['REQUEST_METHOD'] === 'GET'){
    $order->orderDetails();
}
elseif($action === 'cancel_order' && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $order->cancelOrder();
}
else{
    echo json_encode(["message" => "Route Not Found"]);
}


