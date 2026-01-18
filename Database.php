<?php
/**
 * Database Connection & Query Management Class
 * Secure database operations with prepared statements
 */

class Database {
    private $host;
    private $user;
    private $pass;
    private $db_name;
    private $conn;
    private $stmt;
    
    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        require_once __DIR__ . '/../config/config.php';
        
        $this->host = DB_HOST;
        $this->user = DB_USER;
        $this->pass = DB_PASS;
        $this->db_name = DB_NAME;
        
        $this->connect();
    }
    
    /**
     * Connect to database
     */
    private function connect() {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->db_name);
        
        if ($this->conn->connect_error) {
            die('Connection Failed: ' . $this->conn->connect_error);
        }
        
        // Set charset to UTF-8
        $this->conn->set_charset('utf8mb4');
    }
    
    /**
     * Prepare and execute query with parameters
     */
    public function prepare($query) {
        $this->stmt = $this->conn->prepare($query);
        
        if (!$this->stmt) {
            throw new Exception('Prepare failed: ' . $this->conn->error);
        }
        
        return $this;
    }
    
    /**
     * Bind values to prepared statement
     * $param can be a single value or array of values
     * $types can be a string of types or auto-detect
     */
    public function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = MYSQLI_TYPE_LONG;
                    break;
                case is_float($value):
                    $type = MYSQLI_TYPE_DOUBLE;
                    break;
                case is_bool($value):
                    $type = MYSQLI_TYPE_TINY;
                    break;
                default:
                    $type = MYSQLI_TYPE_STRING;
            }
        }
        
        $this->stmt->bind_param($type, $value);
        return $this;
    }
    
    /**
     * Bind multiple parameters at once
     * Usage: bind_array(['param1' => $val1, 'param2' => $val2])
     */
    public function bindArray($params) {
        foreach ($params as $name => $value) {
            $this->bind($name, $value);
        }
        return $this;
    }
    
    /**
     * Execute the prepared statement
     */
    public function execute() {
        return $this->stmt->execute();
    }
    
    /**
     * Get single result as object
     */
    public function getResult() {
        $result = $this->stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_object();
        }
        
        return null;
    }
    
    /**
     * Get all results as array of objects
     */
    public function getResults() {
        $result = $this->stmt->get_result();
        $results = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_object()) {
                $results[] = $row;
            }
        }
        
        return $results;
    }
    
    /**
     * Get single result as associative array
     */
    public function getResultArray() {
        $result = $this->stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Get all results as array of associative arrays
     */
    public function getResultsArray() {
        $result = $this->stmt->get_result();
        $results = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        
        return $results;
    }
    
    /**
     * Get row count affected
     */
    public function rowCount() {
        return $this->stmt->affected_rows;
    }
    
    /**
     * Get number of rows in result
     */
    public function resultCount() {
        $result = $this->stmt->get_result();
        return $result->num_rows;
    }
    
    /**
     * Get last inserted ID
     */
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
    
    /**
     * Start transaction
     */
    public function beginTransaction() {
        $this->conn->begin_transaction();
        return $this;
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        $this->conn->commit();
        return $this;
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->conn->rollback();
        return $this;
    }
    
    /**
     * Quote/escape value for SQL
     */
    public function quote($value) {
        if (is_null($value)) {
            return 'NULL';
        }
        
        return "'" . $this->conn->real_escape_string($value) . "'";
    }
    
    /**
     * Execute raw query (USE WITH CAUTION)
     */
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    /**
     * Close database connection
     */
    public function close() {
        if ($this->stmt) {
            $this->stmt->close();
        }
        $this->conn->close();
    }
    
    /**
     * Get connection object
     */
    public function getConnection() {
        return $this->conn;
    }
}

?>
