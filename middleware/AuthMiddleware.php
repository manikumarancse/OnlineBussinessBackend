<?php

require_once __DIR__ . '/../config/jwt.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware {

    public static function verifyToken() {
        
        $authHeader = '';

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if (!$authHeader) {
            echo json_encode(["message" => "Authorization header missing"]);
            exit;
        }


        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            echo json_encode(["message" => "Invalid Authorization format"]);
            exit;
        }

        $jwt = $matches[1];

        global $secret_key;

        try {
            $decoded = JWT::decode($jwt, new Key($secret_key, 'HS256'));
            return $decoded->data; // return user data

        } catch (Exception $e) {
            echo json_encode(["message" => "Invalid or Expired Token"]);
            exit;
        }
    }
}
