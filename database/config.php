<?php
/**
 * Database Configuration
 * 
 * InfinityFree Remote Database Connection
 * 
 * IMPORTANT SECURITY NOTICE:
 * - This file contains sensitive database credentials
 * - In production, consider moving credentials to environment variables
 * - Ensure this file is never accessible via direct URL access
 * - File permissions should be set to 644 or 640
 */

// ============================================================================
// DATABASE CREDENTIALS (InfinityFree)
// ============================================================================

define('DB_HOST', 'sql305.infinityfree.com');    // InfinityFree MySQL host
define('DB_NAME', 'if0_41268719_indolist_words'); // Database name
define('DB_USER', 'if0_41268719');                // Database username
define('DB_PASS', 'KopiToba908');                            // Password: Use your vPanel Password

// ============================================================================
// DATABASE CONNECTION CLASS (MySQLi)
// ============================================================================

class Database {
    private static $instance = null;
    private $connection;
    private $error;
    
    private function __construct() {
        $this->connect();
    }
    
    /**
     * Establish database connection using MySQLi
     */
    private function connect() {
        // Suppress warnings, handle errors manually
        $this->connection = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Check connection success
        if ($this->connection->connect_error) {
            $this->error = "Connection failed: " . $this->connection->connect_error;
            error_log("Database Error: " . $this->error);
            
            // Return JSON error for API calls
            if (strpos($_SERVER['REQUEST_URI'], 'api.php') !== false) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Database connection failed. Please contact administrator.'
                ]);
                exit;
            }
            
            // Show user-friendly error for web pages
            die('<div style="text-align:center;padding:50px;font-family:sans-serif;">
                <h2 style="color:#dc2626;">⚠️ Database Connection Error</h2>
                <p style="color:#666;">Unable to connect to the database. Please try again later.</p>
            </div>');
        }
        
        // Set charset to utf8mb4 for full Unicode support
        $this->connection->set_charset('utf8mb4');
        
        // Disable persistent connections for InfinityFree compatibility
        $this->connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get MySQLi connection object
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Get connection error message
     */
    public function getError() {
        return $this->error;
    }
    
    /**
     * Check if connection is successful
     */
    public function isConnected() {
        return $this->connection && !$this->connection->connect_error;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Close connection on destruction
     */
    public function __destruct() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Get database connection (shorthand)
 * @return mysqli
 */
function getDb() {
    return Database::getInstance()->getConnection();
}

/**
 * Test database connection
 * @return array Connection status
 */
function testConnection() {
    try {
        $db = Database::getInstance();
        
        if ($db->isConnected()) {
            $conn = $db->getConnection();
            
            // Get database info
            $result = $conn->query("SELECT DATABASE() as db_name");
            $row = $result->fetch_assoc();
            
            // Get word count
            $result = $conn->query("SELECT COUNT(*) as total FROM indolist_words");
            $wordCount = $row ? $result->fetch_assoc()['total'] : 0;
            
            return [
                'success' => true,
                'status' => 'connected',
                'host' => DB_HOST,
                'database' => $row['db_name'],
                'total_words' => (int)$wordCount,
                'message' => 'Database connection successful!'
            ];
        } else {
            return [
                'success' => false,
                'status' => 'disconnected',
                'error' => $db->getError()
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'status' => 'error',
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Search words by prefix and/or suffix
 * @param mysqli $conn Database connection
 * @param string $prefix Word prefix (optional)
 * @param string $suffix Word suffix (optional)
 * @param int $limit Maximum results
 * @return array Found words
 */
function searchWords($conn, $prefix = '', $suffix = '', $limit = 100) {
    $conditions = [];
    $params = [];
    $types = '';
    
    if ($prefix !== '') {
        $conditions[] = "word LIKE ?";
        $params[] = $prefix . '%';
        $types .= 's';
    }
    
    if ($suffix !== '') {
        $conditions[] = "word LIKE ?";
        $params[] = '%' . $suffix;
        $types .= 's';
    }
    
    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
    
    $sql = "SELECT word FROM indolist_words $whereClause LIMIT ?";
    $params[] = (int)$limit;
    $types .= 'i';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $words = [];
    while ($row = $result->fetch_assoc()) {
        $words[] = $row['word'];
    }
    
    $stmt->close();
    return $words;
}

/**
 * Get word count statistics
 * @param mysqli $conn Database connection
 * @return array Statistics
 */
function getWordStats($conn) {
    $result = $conn->query("
        SELECT 
            COUNT(*) as total_words,
            MIN(word_length) as min_length,
            MAX(word_length) as max_length
        FROM indolist_words
    ");
    return $result->fetch_assoc();
}

/**
 * Get random words
 * @param mysqli $conn Database connection
 * @param int $count Number of words
 * @return array Random words
 */
function getRandomWords($conn, $count = 10) {
    $count = min((int)$count, 100); // Limit to prevent abuse
    
    $stmt = $conn->prepare("
        SELECT word FROM indolist_words 
        ORDER BY RAND() 
        LIMIT ?
    ");
    $stmt->bind_param('i', $count);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $words = [];
    while ($row = $result->fetch_assoc()) {
        $words[] = $row['word'];
    }
    
    $stmt->close();
    return $words;
}

// ============================================================================
// CONNECTION TEST (Uncomment to test)
// ============================================================================
// $status = testConnection();
// echo json_encode($status, JSON_PRETTY_PRINT);

// ============================================================================
// USAGE EXAMPLE
// ============================================================================
// $conn = getDb();
// if ($conn) {
//     $words = searchWords($conn, 'ber', 'kan', 50);
//     print_r($words);
// }
