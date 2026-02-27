<?php
/**
 * Railway.app MySQL Database Connection
 * 
 * This file demonstrates how to connect to the MySQL database
 * using Railway.app's environment variables.
 * 
 * Prerequisites:
 * 1. Deploy MySQL database on Railway.app
 * 2. Set up environment variables (automatically provided by Railway)
 * 3. Import the indolist_schema.sql file into the database
 */

// Railway.app automatically provides these environment variables
$host = getenv('MYSQLHOST') ?: getenv('MYSQL_HOST') ?: 'localhost';
$port = getenv('MYSQLPORT') ?: getenv('MYSQL_PORT') ?: '3306';
$username = getenv('MYSQLUSER') ?: getenv('MYSQL_USERNAME') ?: 'root';
$password = getenv('MYSQLPASSWORD') ?: getenv('MYSQL_PASSWORD') ?: '';
$database = getenv('MYSQLDATABASE') ?: getenv('MYSQL_DATABASE') ?: 'sambung_kata';

// Build DSN (Data Source Name)
$dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

// PDO Options for optimal performance
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,      // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,            // Return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                       // Use native prepared statements
    PDO::ATTR_PERSISTENT         => true,                        // Use persistent connections
];

try {
    // Create PDO connection
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Connection successful
    // echo "Connected to MySQL database successfully!";
    
} catch (PDOException $e) {
    // Connection failed
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

/**
 * Example: Search words by prefix and suffix
 * 
 * @param PDO $pdo Database connection
 * @param string $prefix Word prefix (optional)
 * @param string $suffix Word suffix (optional)
 * @param int $limit Maximum results to return
 * @return array Found words
 */
function searchWords($pdo, $prefix = '', $suffix = '', $limit = 100) {
    $sql = "SELECT word FROM indolist_words WHERE 1=1";
    $params = [];
    
    if ($prefix !== '') {
        $sql .= " AND word LIKE :prefix";
        $params[':prefix'] = $prefix . '%';
    }
    
    if ($suffix !== '') {
        $sql .= " AND word LIKE :suffix";
        $params[':suffix'] = '%' . $suffix;
    }
    
    $sql .= " LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Example: Get word count statistics
 */
function getWordStats($pdo) {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_words,
            MIN(word_length) as min_length,
            MAX(word_length) as max_length,
            AVG(word_length) as avg_length
        FROM indolist_words
    ");
    return $stmt->fetch();
}

/**
 * Example: Get random words
 */
function getRandomWords($pdo, $count = 10) {
    $stmt = $pdo->prepare("
        SELECT word FROM indolist_words 
        ORDER BY RAND() 
        LIMIT :count
    ");
    $stmt->bindValue(':count', (int)$count, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ============================================================================
// USAGE EXAMPLES
// ============================================================================

// Example 1: Search for words with prefix "ber"
// $words = searchWords($pdo, 'ber', '', 50);
// print_r($words);

// Example 2: Search for words with suffix "kan"
// $words = searchWords($pdo, '', 'kan', 50);
// print_r($words);

// Example 3: Search for words with prefix "pe" and suffix "an"
// $words = searchWords($pdo, 'pe', 'an', 50);
// print_r($words);

// Example 4: Get database statistics
// $stats = getWordStats($pdo);
// print_r($stats);

// Example 5: Get 10 random words
// $words = getRandomWords($pdo, 10);
// print_r($words);
