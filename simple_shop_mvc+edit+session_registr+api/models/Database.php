<?php
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    public $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8");
            
        } catch (Exception $exception) {
            if (($_GET['page'] ?? '') === 'api') {
                throw $exception;
            }
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
}
?>