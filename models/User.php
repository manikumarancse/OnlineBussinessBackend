<?php
class User {

    private $conn;
    private $table = "users";

    public $id;
    public $name;
    public $email;
    public $password;
    public $phone;
    public $role;

    public function __construct($db){
        $this->conn = $db;
    }

    public function register() {

        $query = "INSERT INTO " . $this->table . "
                  SET name = :name,
                      email = :email,
                      password = :password,
                      phone = :phone,
                      role = :role";

        $stmt = $this->conn->prepare($query);

        $this->password = password_hash($this->password, PASSWORD_BCRYPT);

        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':password', $this->password);
        $stmt->bindParam(':phone', $this->phone);
        $stmt->bindParam(':role', $this->role);

        if($stmt->execute()){
            return true;
        }

        return false;
    }

    public function login() {

        $query = "SELECT * FROM " . $this->table . " WHERE email = :email LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $this->email);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row){
            if(password_verify($this->password, $row['password'])){
                return $row;
            }
        }

        return false;
    }

}
