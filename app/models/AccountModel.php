<?php
require_once 'CRMService.php';

class AccountModel {
    private $conn;
    private $table_name = "account";
    private $crmService;

    public function __construct($db) {
        $this->conn = $db;
        $this->crmService = new CRMService();
    }

    public function getAccountByUsername($username) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE username = :username LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function save($username, $fullName, $email, $phone, $password, $role = 'user') {
        if ($this->getAccountByUsername($username)) {
            return false;
        }
        $query = "INSERT INTO " . $this->table_name . " 
                (username, fullname, email, phone, password, role)
                VALUES (:username, :fullname, :email, :phone, :password, :role)";
        $stmt = $this->conn->prepare($query);

        $username = htmlspecialchars(strip_tags($username));
        $fullName = htmlspecialchars(strip_tags($fullName));
        $email    = htmlspecialchars(strip_tags($email));
        $phone    = htmlspecialchars(strip_tags($phone));
        $password = password_hash($password, PASSWORD_BCRYPT);
        $role     = htmlspecialchars(strip_tags($role));

        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":fullname", $fullName);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":role", $role);

        $res = $stmt->execute();

        if ($res) {
            // Đồng bộ lên CRM ngoài (HubSpot)
            $this->crmService->createContact($fullName, $email, $phone);
            
        }
        return $res;
    }

    public function getContacts($limit = 10) {
        return $this->crmService->getContacts($limit);
    }
}
?>
