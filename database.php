<?php
/**
 * Database Connection File
 * Uses configuration from config.php
 */

// Define access constant for config.php
define('APP_ACCESS', true);

// Load configuration
require_once __DIR__ . '/config.php';

/**
 * MySQLi wrapper to provide PDO-like interface
 * Allows easy migration without rewriting all queries
 */
class DatabaseConnection {
    private $mysqli;
    private $last_result = null;

    public function __construct($host, $user, $pass, $db, $port = 3306) {
        $this->mysqli = @new mysqli($host, $user, $pass, $db, $port);
        
        if ($this->mysqli->connect_errno) {
            throw new Exception('Database connection failed: (' . $this->mysqli->connect_errno . ') ' . $this->mysqli->connect_error);
        }
        
        // Set charset and collation
        if (!empty(DB_CHARSET)) {
            $this->mysqli->set_charset(DB_CHARSET);
        }
    }

    /**
     * Execute a query and return a result wrapper
     */
    public function query($sql) {
        $result = $this->mysqli->query($sql);
        
        if (!$result) {
            if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
                throw new Exception('Query failed: ' . $this->mysqli->error);
            }
            return false;
        }
        
        return new MySQLiResult($result);
    }

    /**
     * Prepare a statement for parameterized queries
     */
    public function prepare($sql) {
        $stmt = $this->mysqli->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $this->mysqli->error);
        }
        
        return new MySQLiStatement($stmt);
    }

    /**
     * Get the underlying mysqli object
     */
    public function getMysqli() {
        return $this->mysqli;
    }

    /**
     * Get the last inserted ID (PDO: lastInsertId())
     */
    public function lastInsertId() {
        return $this->mysqli->insert_id;
    }

    /**
     * Close the connection
     */
    public function close() {
        return $this->mysqli->close();
    }
}

/**
 * Wrapper for mysqli_result to provide PDO-like methods
 */
class MySQLiResult {
    private $result;

    public function __construct($result) {
        $this->result = $result;
    }

    /**
     * Fetch a single column from the first row (PDO: fetchColumn())
     */
    public function fetchColumn($column = 0) {
        if ($row = $this->result->fetch_array(MYSQLI_NUM)) {
            return $row[$column] ?? null;
        }
        return null;
    }

    /**
     * Fetch all rows as associative arrays (PDO: fetchAll())
     */
    public function fetchAll($mode = MYSQLI_ASSOC) {
        $rows = [];
        while ($row = $this->result->fetch_array($mode)) {
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Fetch a single row as associative array (PDO: fetch())
     */
    public function fetch($mode = MYSQLI_ASSOC) {
        return $this->result->fetch_array($mode);
    }

    /**
     * Get number of rows in result
     */
    public function rowCount() {
        return $this->result->num_rows;
    }

    /**
     * Proxy other methods to the underlying result
     */
    public function __get($name) {
        return $this->result->$name;
    }
}

/**
 * Wrapper for mysqli_stmt to provide PDO-like interface
 */
class MySQLiStatement {
    private $stmt;

    public function __construct($stmt) {
        $this->stmt = $stmt;
    }

    /**
     * Execute with parameters (PDO: execute())
     */
    public function execute($params = []) {
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $this->stmt->bind_param($types, ...$params);
        }
        
        return $this->stmt->execute();
    }

    /**
     * Fetch a single row as associative array
     */
    public function fetch() {
        $result = $this->stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    }

    /**
     * Fetch all rows as associative arrays
     */
    public function fetchAll() {
        $result = $this->stmt->get_result();
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /**
     * Fetch a single column from the first row
     */
    public function fetchColumn($column = 0) {
        $result = $this->stmt->get_result();
        if ($result && $row = $result->fetch_array(MYSQLI_NUM)) {
            return $row[$column] ?? null;
        }
        return null;
    }

    /**
     * Get affected rows count
     */
    public function rowCount() {
        return $this->stmt->affected_rows;
    }

    /**
     * Proxy other methods to the underlying statement
     */
    public function __call($method, $args) {
        return call_user_func_array([$this->stmt, $method], $args);
    }
}

// Start session early so it's available for login/registration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create database connection
try {
    $conn = new DatabaseConnection(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
} catch (Exception $e) {
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
        die('Database connection failed: ' . $e->getMessage());
    } else {
        die('Database connection failed. Please contact the administrator.');
    }
}

// Check if maintenance mode is enabled
if (MAINTENANCE_MODE && !defined('MAINTENANCE_OVERRIDE')) {
    // Check if user is admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        die('<h1>Maintenance Mode</h1><p>' . MAINTENANCE_MESSAGE . '</p>');
    }
}
?>
