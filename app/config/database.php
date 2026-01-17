<?php
/* app/config/database.php */
class Database
{
    private $host     = 'localhost';
    private $db_name  = 'my_store1';
    private $username = 'root';
    private $password = '';
    public  $conn;

    public function getConnection(): PDO
    {
        if ($this->conn) return $this->conn;

        $this->conn = new PDO(
            "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
            $this->username,
            $this->password,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
            ]
        );
        return $this->conn;
    }
}

/* ───────────── QUAN TRỌNG ─────────────
   Khi file được require, ta tạo đối tượng và **return** kết nối
   ⇒  seed_accessories.php nhận được PDO ngay */
$database = new Database();
return $database->getConnection();
