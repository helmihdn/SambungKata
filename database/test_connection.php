<?php
/**
 * Database Connection Test
 * 
 * Run this file to verify your InfinityFree database connection is working.
 * Access via: http://yourdomain.com/database/test_connection.php
 * 
 * IMPORTANT: Delete this file after confirming connection works!
 */

// Include database configuration
require_once __DIR__ . '/config.php';

// Set headers
header('Content-Type: application/json');

// Test the connection
$testResult = testConnection();

// Add additional diagnostics
if ($testResult['success']) {
    $conn = getDb();
    
    // Test query performance
    $startTime = microtime(true);
    $words = searchWords($conn, 'ber', '', 10);
    $queryTime = round((microtime(true) - $startTime) * 1000, 2);
    
    $testResult['query_test'] = [
        'prefix' => 'ber',
        'results_found' => count($words),
        'query_time_ms' => $queryTime,
        'sample_words' => array_slice($words, 0, 5)
    ];
    
    // Get table info
    $stats = getWordStats($conn);
    $testResult['table_stats'] = $stats;
}

// Output result
echo json_encode($testResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
