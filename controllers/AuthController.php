<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/jwt.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthController {

    private $user;

    public function __construct($db){
        $this->user = new User($db);
    }

    public function register() {

        $data = json_decode(file_get_contents("php://input"));

        if(
            empty($data->name) ||
            empty($data->email) ||
            empty($data->password)
        ){
            echo json_encode(["message" => "Incomplete Data"]);
            return;
        }

        $this->user->name = $data->name;
        $this->user->email = $data->email;
        $this->user->password = $data->password;
        $this->user->phone = $data->phone ?? '';
        $this->user->role = 'customer';

        if($this->user->register()){
            echo json_encode(["message" => "User Registered Successfully"]);
        } else {
            echo json_encode(["message" => "Registration Failed"]);
        }
    }

    public function login() {

        $data = json_decode(file_get_contents("php://input"));

        if(
            empty($data->email) ||
            empty($data->password)
        ){
            echo json_encode(["message" => "Incomplete Data"]);
            return;
        }

        $this->user->email = $data->email;
        $this->user->password = $data->password;

        $result = $this->user->login();

        if($result){

            global $secret_key, $issuer, $audience, $issued_at, $expiration_time;

            $payload = [
                "iss" => $issuer,
                "aud" => $audience,
                "iat" => $issued_at,
                "exp" => $expiration_time,
                "data" => [
                    "id" => $result['id'],
                    "name" => $result['name'],
                    "email" => $result['email'],
                    "role" => $result['role']
                ]
            ];

            $jwt = JWT::encode($payload, $secret_key, 'HS256');

            echo json_encode([
                "message" => "Login Successful",
                "token" => $jwt
            ]);
        }
        else {
                    echo json_encode(["message" => "Invalid Credentials"]);
                }
            }

}
