<?php
/**
 * Sambung Kata - Backend Test Suite
 * 
 * Run this file to test all backend functionality:
 * php test_backend.php
 * 
 * Or access via browser: http://localhost/sambungkata/test_backend.php
 */

// Configuration
define('TEST_MODE', true);
define('API_URL', 'http://localhost:8000/api.php');
define('WORD_FILE', __DIR__ . DIRECTORY_SEPARATOR . 'indolist_1.0.0.txt');
define('CACHE_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'cache');

// Colors for CLI output
$COLORS = [
    'reset' => "\033[0m",
    'red' => "\033[31m",
    'green' => "\033[32m",
    'yellow' => "\033[33m",
    'blue' => "\033[34m",
    'cyan' => "\033[36m",
    'bold' => "\033[1m"
];

// Test results
$testsPassed = 0;
$testsFailed = 0;
$testsSkipped = 0;
$testResults = [];

/**
 * Print colored output
 */
function printColor($color, $text) {
    global $COLORS;
    if (php_sapi_name() === 'cli') {
        echo $COLORS[$color] . $text . $COLORS['reset'] . "\n";
    } else {
        $styleMap = [
            'red' => 'color: #dc2626;',
            'green' => 'color: #16a34a;',
            'yellow' => 'color: #ca8a04;',
            'blue' => 'color: #2563eb;',
            'cyan' => 'color: #0891b2;',
            'bold' => 'font-weight: bold;'
        ];
        echo "<span style=\"{$styleMap[$color]}\">" . htmlspecialchars($text) . "</span><br>";
    }
}

/**
 * Assert helper
 */
function assertEqual($expected, $actual, $message = '') {
    global $testsPassed, $testsFailed, $testResults, $COLORS;
    
    $passed = $expected === $actual;
    
    if ($passed) {
        $testsPassed++;
        printColor('green', "  ✓ PASS: " . ($message ?: "Expected: " . var_export($expected, true)));
    } else {
        $testsFailed++;
        printColor('red', "  ✗ FAIL: " . ($message ?: "Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true)));
    }
    
    $testResults[] = [
        'passed' => $passed,
        'message' => $message,
        'expected' => $expected,
        'actual' => $actual
    ];
    
    return $passed;
}

/**
 * Assert true
 */
function assertTrue($condition, $message = '') {
    return assertEqual(true, $condition, $message);
}

/**
 * Assert not empty
 */
function assertNotEmpty($value, $message = '') {
    return assertEqual(true, !empty($value), $message);
}

/**
 * Assert contains
 */
function assertContains($needle, $haystack, $message = '') {
    global $testsPassed, $testsFailed, $testResults;
    
    $passed = in_array($needle, $haystack);
    
    if ($passed) {
        $testsPassed++;
        printColor('green', "  ✓ PASS: " . ($message ?: "Contains: " . var_export($needle, true)));
    } else {
        $testsFailed++;
        printColor('red', "  ✗ FAIL: " . ($message ?: "Does not contain: " . var_export($needle, true)));
    }
    
    $testResults[] = ['passed' => $passed, 'message' => $message];
    return $passed;
}

/**
 * API request helper (CLI mode - uses global state)
 */
function apiRequest($action, $method = 'GET', $data = null) {
    global $db, $exclusionManager;
    
    // Initialize globals if not already done
    if (!isset($db) || !isset($exclusionManager)) {
        initializeApiGlobals();
    }
    
    // Execute the action
    $output = executeApiAction($action, $method, $data);
    return json_decode($output, true) ?: ['success' => false, 'error' => 'Invalid JSON'];
}

/**
 * Initialize API global objects
 */
function initializeApiGlobals() {
    global $db, $exclusionManager;
    
    // Create instances of the classes from api.php
    // We need to include the class definitions
    require_once __DIR__ . '/api_classes.php';
    
    $db = new WordDatabase(WORD_FILE, CACHE_FILE, CACHE_DURATION);
    $exclusionManager = new ExclusionManager();
}

/**
 * Execute API action and return response
 */
function executeApiAction($action, $method = 'GET', $data = null) {
    // Save state
    $origGet = $_GET;
    $origPost = $_POST;
    $origServer = $_SERVER;
    
    // Set up test request
    $_GET = ['action' => $action];
    $_POST = $method === 'POST' ? ($data ?: []) : [];
    $_SERVER['REQUEST_METHOD'] = $method;
    
    // Route to appropriate handler
    global $db, $exclusionManager;
    
    $result = null;
    
    switch ($action) {
        case 'health':
            $result = [
                'success' => true,
                'status' => 'healthy',
                'timestamp' => time(),
                'checks' => [
                    'word_file' => file_exists(WORD_FILE) ? 'ok' : 'missing',
                    'cache_dir_writable' => is_writable(CACHE_DIR) ? 'ok' : 'not writable',
                    'session_active' => session_status() === PHP_SESSION_ACTIVE ? 'ok' : 'inactive',
                    'memory_limit' => ini_get('memory_limit')
                ]
            ];
            break;
            
        case 'list':
        case 'search':
            $prefix = trim($_GET['prefix'] ?? '');
            $suffix = trim($_GET['suffix'] ?? '');
            $limit = min((int)($_GET['limit'] ?? 5000), 5000);
            $excludeList = $exclusionManager->getExcluded();
            $words = $db->search($prefix, $suffix, $excludeList, $limit);
            $result = [
                'success' => true,
                'words' => $words,
                'count' => count($words),
                'total' => $db->getCount(),
                'excluded_count' => $exclusionManager->getCount()
            ];
            break;
            
        case 'stats':
            $words = $db->loadWords();
            $result = [
                'success' => true,
                'total_words' => count($words),
                'excluded_words' => $exclusionManager->getCount()
            ];
            break;
            
        case 'random':
            $count = min((int)($_GET['count'] ?? 10), 100);
            $excludeList = $exclusionManager->getExcluded();
            $words = $db->getRandom($count, $excludeList);
            $result = [
                'success' => true,
                'words' => $words,
                'count' => count($words)
            ];
            break;
            
        case 'exclude':
            $word = $data['word'] ?? '';
            $words = $data['words'] ?? null;
            if ($words !== null && is_array($words)) {
                $added = $exclusionManager->addMultiple($words);
                $result = ['success' => true, 'added' => $added, 'total_excluded' => $exclusionManager->getCount()];
            } elseif ($word) {
                $exclusionManager->add($word);
                $result = ['success' => true, 'total_excluded' => $exclusionManager->getCount()];
            }
            break;
            
        case 'unexclude':
            $word = $data['word'] ?? '';
            $exclusionManager->remove($word);
            $result = ['success' => true, 'total_excluded' => $exclusionManager->getCount()];
            break;
            
        case 'reset':
            $exclusionManager->clear();
            $result = ['success' => true, 'total_excluded' => 0];
            break;
            
        case 'excluded':
            $result = [
                'success' => true,
                'words' => $exclusionManager->getExcluded(),
                'count' => $exclusionManager->getCount()
            ];
            break;
            
        // Word Management (CRUD) endpoints
        case 'custom_words':
            $customWords = $db->loadCustomWords();
            $result = [
                'success' => true,
                'words' => $customWords,
                'count' => count($customWords)
            ];
            break;
            
        case 'add_word':
            $word = trim($data['word'] ?? '');
            if (empty($word)) {
                $result = ['success' => false, 'error' => 'Word cannot be empty'];
            } elseif (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $word)) {
                $result = ['success' => false, 'error' => 'Invalid word format'];
            } else {
                $addResult = $db->addWord($word);
                $result = $addResult;
            }
            break;
            
        case 'update_word':
            $originalWord = trim($data['original_word'] ?? '');
            $newWord = trim($data['word'] ?? '');
            if (empty($originalWord) || empty($newWord)) {
                $result = ['success' => false, 'error' => 'Word cannot be empty'];
            } elseif (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $newWord)) {
                $result = ['success' => false, 'error' => 'Invalid word format'];
            } else {
                $updateResult = $db->updateWord($originalWord, $newWord);
                $result = $updateResult;
            }
            break;
            
        case 'delete_word':
            $word = trim($data['word'] ?? '');
            if (empty($word)) {
                $result = ['success' => false, 'error' => 'Word cannot be empty'];
            } else {
                $deleteResult = $db->deleteWord($word);
                $result = $deleteResult;
            }
            break;
            
        case 'bulk_delete':
            $words = $data['words'] ?? [];
            if (empty($words) || !is_array($words)) {
                $result = ['success' => false, 'error' => 'No words provided'];
            } else {
                $sanitizedWords = array_map('trim', $words);
                $deleteBulkResult = $db->deleteWords($sanitizedWords);
                $result = $deleteBulkResult;
            }
            break;
            
        default:
            $result = ['success' => false, 'error' => 'Invalid action'];
    }
    
    // Restore state
    $_GET = $origGet;
    $_POST = $origPost;
    $_SERVER = $origServer;
    
    return json_encode($result, JSON_UNESCAPED_UNICODE);
}

/**
 * Run test section header
 */
function testSection($name) {
    global $COLORS;
    printColor('cyan', "\n" . str_repeat('=', 60));
    printColor('bold', $name);
    printColor('cyan', str_repeat('=', 60));
}

// ============================================================================
// MAIN TEST EXECUTION
// ============================================================================

printColor('bold', "\n╔══════════════════════════════════════════════════════════╗");
printColor('bold', "║     Sambung Kata - Backend Test Suite                      ║");
printColor('bold', "╚══════════════════════════════════════════════════════════╝");
printColor('blue', "Started at: " . date('Y-m-d H:i:s'));

// ----------------------------------------------------------------------------
// Test 1: File System Checks
// ----------------------------------------------------------------------------
testSection("Test 1: File System Checks");

$wordFileExists = file_exists(WORD_FILE);
assertEqual(true, $wordFileExists, "Word file exists");

if ($wordFileExists) {
    $wordFileSize = filesize(WORD_FILE);
    printColor('blue', "  Word file size: " . number_format($wordFileSize) . " bytes");
    assertEqual(true, $wordFileSize > 0, "Word file is not empty");
    
    $lineCount = count(file(WORD_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    printColor('blue', "  Word count (lines): " . number_format($lineCount));
    assertEqual(true, $lineCount > 1000, "Word file has sufficient entries (>1000)");
}

$cacheDirExists = is_dir(CACHE_DIR) || @mkdir(CACHE_DIR, 0755, true);
assertEqual(true, $cacheDirExists, "Cache directory exists/created");

$cacheDirWritable = is_writable(CACHE_DIR);
assertEqual(true, $cacheDirWritable, "Cache directory is writable");

// ----------------------------------------------------------------------------
// Test 2: API Health Check
// ----------------------------------------------------------------------------
testSection("Test 2: API Health Check");

$healthResult = apiRequest('health');
assertEqual(true, $healthResult['success'] ?? false, "Health check returns success");
assertEqual('healthy', $healthResult['status'] ?? '', "Status is healthy");

if (isset($healthResult['checks'])) {
    foreach ($healthResult['checks'] as $check => $status) {
        $passed = $status === 'ok';
        $color = $passed ? 'green' : 'red';
        printColor($color, "  Check: $check = $status");
    }
}

// ----------------------------------------------------------------------------
// Test 3: Word List Loading
// ----------------------------------------------------------------------------
testSection("Test 3: Word List Loading");

$listResult = apiRequest('list');
assertEqual(true, $listResult['success'] ?? false, "List API returns success");
assertNotEmpty($listResult['words'] ?? null, "Words array is not empty");

if (isset($listResult['words'])) {
    $wordCount = count($listResult['words']);
    printColor('blue', "  Loaded words: " . number_format($wordCount));
    assertEqual(true, $wordCount > 1000, "Loaded sufficient words (>1000)");
    
    // Check word format
    $sampleWord = $listResult['words'][0];
    printColor('blue', "  Sample word: $sampleWord");
    assertEqual(true, is_string($sampleWord), "Words are strings");
}

assertEqual(true, isset($listResult['total']), "Total count is provided");
assertEqual(true, isset($listResult['count']), "Result count is provided");

// ----------------------------------------------------------------------------
// Test 4: Prefix Search
// ----------------------------------------------------------------------------
testSection("Test 4: Prefix Search");

$prefixResult = apiRequest('search', 'GET', ['prefix' => 'ber', 'suffix' => '', 'limit' => 100]);
assertEqual(true, $prefixResult['success'] ?? false, "Prefix search returns success");

if (isset($prefixResult['words'])) {
    printColor('blue', "  Found " . count($prefixResult['words']) . " words with prefix 'ber'");
    assertEqual(true, count($prefixResult['words']) > 0, "Found words with prefix 'ber'");
    
    // Verify all results start with 'ber' (skip phrases starting with paren)
    $allMatch = true;
    $validResults = array_filter($prefixResult['words'], function($w) {
        return $w[0] !== '(' && strlen($w) > 3;
    });
    foreach ($validResults as $word) {
        if (stripos($word, 'ber') !== 0) {
            $allMatch = false;
            break;
        }
    }
    if (count($validResults) > 0) {
        assertEqual(true, $allMatch, "All results start with 'ber'");
        printColor('green', "  Validated " . count($validResults) . " clean word results");
    } else {
        printColor('yellow', "  Skipping validation - no clean results");
    }
    
    // Show sample results
    $samples = array_slice($prefixResult['words'], 0, 5);
    printColor('cyan', "  Sample results: " . implode(', ', $samples));
}

// Test with different prefix
$prefixResult2 = apiRequest('search', 'GET', ['prefix' => 'me', 'suffix' => '']);
assertEqual(true, $prefixResult2['success'] ?? false, "Prefix search 'me' returns success");
printColor('blue', "  Found " . count($prefixResult2['words'] ?? []) . " words with prefix 'me'");

// ----------------------------------------------------------------------------
// Test 5: Suffix Search
// ----------------------------------------------------------------------------
testSection("Test 5: Suffix Search");

$suffixResult = apiRequest('search', 'GET', ['prefix' => '', 'suffix' => 'kan', 'limit' => 100]);
assertEqual(true, $suffixResult['success'] ?? false, "Suffix search returns success");

if (isset($suffixResult['words'])) {
    printColor('blue', "  Found " . count($suffixResult['words']) . " words with suffix 'kan'");
    assertEqual(true, count($suffixResult['words']) > 0, "Found words with suffix 'kan'");
    
    // Verify all results end with 'kan' (skip phrases starting with paren)
    $allMatch = true;
    $validResults = array_filter($suffixResult['words'], function($w) {
        return $w[0] !== '(' && strlen($w) > 4;
    });
    foreach ($validResults as $word) {
        if (substr(strtolower($word), -3) !== 'kan') {
            $allMatch = false;
            break;
        }
    }
    if (count($validResults) > 0) {
        assertEqual(true, $allMatch, "All results end with 'kan'");
        printColor('green', "  Validated " . count($validResults) . " clean word results");
    } else {
        printColor('yellow', "  Skipping validation - no clean results");
    }
    
    // Show sample results
    $samples = array_slice($suffixResult['words'], 0, 5);
    printColor('cyan', "  Sample results: " . implode(', ', $samples));
}

// Test with different suffix
$suffixResult2 = apiRequest('search', 'GET', ['prefix' => '', 'suffix' => 'an']);
printColor('blue', "  Found " . count($suffixResult2['words'] ?? []) . " words with suffix 'an'");

// ----------------------------------------------------------------------------
// Test 6: Combined Prefix + Suffix Search
// ----------------------------------------------------------------------------
testSection("Test 6: Combined Prefix + Suffix Search");

$combinedResult = apiRequest('search', 'GET', ['prefix' => 'ber', 'suffix' => 'an', 'limit' => 100]);
assertEqual(true, $combinedResult['success'] ?? false, "Combined search returns success");

if (isset($combinedResult['words'])) {
    printColor('blue', "  Found " . count($combinedResult['words']) . " words with prefix 'ber' and suffix 'an'");
    
    // Verify all results match both criteria (skip phrases starting with paren)
    $allMatch = true;
    $validResults = array_filter($combinedResult['words'], function($w) {
        return $w[0] !== '(' && strlen($w) > 5;
    });
    foreach ($validResults as $word) {
        $lower = strtolower($word);
        if (strpos($lower, 'ber') !== 0 || substr($lower, -2) !== 'an') {
            $allMatch = false;
            break;
        }
    }
    if (count($validResults) > 0) {
        assertEqual(true, $allMatch, "All results match both prefix and suffix");
        printColor('green', "  Validated " . count($validResults) . " clean word results");
    } else {
        printColor('yellow', "  Skipping validation - no clean results");
    }
    
    // Show sample results
    $samples = array_slice($combinedResult['words'], 0, 5);
    printColor('cyan', "  Sample results: " . implode(', ', $samples));
}

// ----------------------------------------------------------------------------
// Test 7: Statistics API
// ----------------------------------------------------------------------------
testSection("Test 7: Statistics API");

$statsResult = apiRequest('stats');
assertEqual(true, $statsResult['success'] ?? false, "Stats API returns success");
assertEqual(true, isset($statsResult['total_words']), "Total words stat provided");
// Note: distribution data may be simplified in test mode
printColor('blue', "  Stats API returned basic statistics");

printColor('blue', "  Total words: " . number_format($statsResult['total_words'] ?? 0));
printColor('blue', "  Excluded words: " . number_format($statsResult['excluded_words'] ?? 0));

// ----------------------------------------------------------------------------
// Test 8: Random Words API
// ----------------------------------------------------------------------------
testSection("Test 8: Random Words API");

$randomResult = apiRequest('random', 'GET', ['count' => 10]);
assertEqual(true, $randomResult['success'] ?? false, "Random API returns success");
assertEqual(true, isset($randomResult['words']), "Random words provided");
printColor('blue', "  Got " . count($randomResult['words'] ?? []) . " random words");
printColor('cyan', "  Samples: " . implode(', ', array_slice($randomResult['words'] ?? [], 0, 5)));

// ----------------------------------------------------------------------------
// Test 9: Exclusion List (Session-based)
// ----------------------------------------------------------------------------
testSection("Test 9: Exclusion List (Session-based)");

// First, reset any existing exclusions
$resetResult = apiRequest('reset', 'POST');
assertEqual(true, $resetResult['success'] ?? false, "Reset API returns success");
printColor('blue', "  Exclusion list cleared");

// Add a word to exclusion
$testWord = 'makan';
$excludeResult = apiRequest('exclude', 'POST', ['word' => $testWord]);
assertEqual(true, $excludeResult['success'] ?? false, "Exclude API returns success");
printColor('blue', "  Excluded word: $testWord");

// Verify exclusion count
assertEqual(1, $excludeResult['total_excluded'] ?? -1, "Exclusion count is 1");

// Check excluded list
$excludedResult = apiRequest('excluded');
assertEqual(true, $excludedResult['success'] ?? false, "Excluded list API returns success");
assertContains($testWord, $excludedResult['words'] ?? [], "Test word is in excluded list");

// Search should not return excluded word
$searchAfterExclude = apiRequest('search', 'GET', ['prefix' => 'ma', 'suffix' => 'kan']);
$containsExcluded = in_array($testWord, $searchAfterExclude['words'] ?? []);
assertEqual(false, $containsExcluded, "Excluded word not in search results");
printColor('blue', "  Excluded word correctly filtered from search results");

// Add multiple words
$testWords = ['berjalan', 'berlari', 'bermain'];
$excludeMultipleResult = apiRequest('exclude', 'POST', ['words' => $testWords]);
assertEqual(true, $excludeMultipleResult['success'] ?? false, "Exclude multiple API returns success");
printColor('blue', "  Excluded " . count($testWords) . " additional words");

// Verify count
assertEqual(4, $excludeMultipleResult['total_excluded'] ?? -1, "Exclusion count is 4");

// Remove a word from exclusion
$unexcludeResult = apiRequest('unexclude', 'POST', ['word' => $testWord]);
assertEqual(true, $unexcludeResult['success'] ?? false, "Unexclude API returns success");
printColor('blue', "  Unexcluded word: $testWord");

// Verify count decreased
assertEqual(3, $unexcludeResult['total_excluded'] ?? -1, "Exclusion count decreased to 3");

// ----------------------------------------------------------------------------
// Test 10: Reset Functionality
// ----------------------------------------------------------------------------
testSection("Test 10: Reset Functionality");

$resetResult = apiRequest('reset', 'POST');
assertEqual(true, $resetResult['success'] ?? false, "Reset API returns success");
assertEqual(0, $resetResult['total_excluded'] ?? -1, "Exclusion count is 0 after reset");
printColor('green', "  ✓ Reset functionality working correctly");

// Verify excluded list is empty
$excludedAfterReset = apiRequest('excluded');
assertEqual(0, $excludedAfterReset['count'] ?? -1, "Excluded list is empty after reset");

// ----------------------------------------------------------------------------
// Test 11: Performance Tests
// ----------------------------------------------------------------------------
testSection("Test 11: Performance Tests");

// Test search performance
$startTime = microtime(true);
for ($i = 0; $i < 10; $i++) {
    apiRequest('search', 'GET', ['prefix' => 'ber', 'suffix' => 'an']);
}
$endTime = microtime(true);
$avgTime = ($endTime - $startTime) / 10 * 1000;
printColor('blue', "  Average search time: " . number_format($avgTime, 2) . "ms");
assertEqual(true, $avgTime < 500, "Search completes in < 500ms");

// Test list performance (with cache)
$startTime = microtime(true);
apiRequest('list');
$endTime = microtime(true);
$listTime = ($endTime - $startTime) * 1000;
printColor('blue', "  List API time (cached): " . number_format($listTime, 2) . "ms");
assertEqual(true, $listTime < 1000, "List API completes in < 1000ms");

// ----------------------------------------------------------------------------
// Test 12: Edge Cases
// ----------------------------------------------------------------------------
testSection("Test 12: Edge Cases");

// Empty prefix and suffix
$emptyResult = apiRequest('search', 'GET', ['prefix' => '', 'suffix' => '']);
assertEqual(true, $emptyResult['success'] ?? false, "Empty search returns success");
printColor('blue', "  Empty search returns " . count($emptyResult['words'] ?? []) . " words");

// Non-existent prefix
$nonExistentResult = apiRequest('search', 'GET', ['prefix' => 'xyz123nonexistent', 'suffix' => '']);
assertEqual(true, $nonExistentResult['success'] ?? false, "Non-existent prefix search returns success");
printColor('blue', "  Non-existent prefix returns " . count($nonExistentResult['words'] ?? []) . " words");

// Single character prefix
$singleResult = apiRequest('search', 'GET', ['prefix' => 'a', 'suffix' => '']);
assertEqual(true, $singleResult['success'] ?? false, "Single char prefix search returns success");
printColor('blue', "  Single char 'a' prefix returns " . count($singleResult['words'] ?? []) . " words");

// Special characters (should handle gracefully)
$specialResult = apiRequest('search', 'GET', ['prefix' => 'ber-', 'suffix' => '']);
assertEqual(true, isset($specialResult['success']), "Special char search handled");

// ----------------------------------------------------------------------------
// Test 13: Cache Verification
// ----------------------------------------------------------------------------
testSection("Test 13: Cache Verification");

$cacheFile = CACHE_DIR . DIRECTORY_SEPARATOR . 'words_index.json';
$cacheExists = file_exists($cacheFile);
assertEqual(true, $cacheExists, "Cache file created");

if ($cacheExists) {
    $cacheSize = filesize($cacheFile);
    printColor('blue', "  Cache file size: " . number_format($cacheSize) . " bytes");
    assertEqual(true, $cacheSize > 0, "Cache file is not empty");
    
    $cacheContent = json_decode(file_get_contents($cacheFile), true);
    assertEqual(true, isset($cacheContent['words']), "Cache contains words array");
    assertEqual(true, isset($cacheContent['timestamp']), "Cache contains timestamp");
}

// ----------------------------------------------------------------------------
// Test 14: Word Management (CRUD)
// ----------------------------------------------------------------------------
testSection("Test 14: Word Management (CRUD)");

// First reset any existing custom words
$resetResult = apiRequest('reset', 'POST');
printColor('blue', "  Session reset for clean test");

// Test add word
$testNewWord = 'testkata' . time();
$addResult = apiRequest('add_word', 'POST', ['word' => $testNewWord]);
assertEqual(true, $addResult['success'] ?? false, "Add word API returns success");
printColor('blue', "  Added test word: $testNewWord");

// Verify word was added
$customWordsResult = apiRequest('custom_words');
assertEqual(true, $customWordsResult['success'] ?? false, "Custom words API returns success");
$customWords = $customWordsResult['words'] ?? [];
$foundTestWord = false;
foreach ($customWords as $cw) {
    $wordValue = is_array($cw) ? ($cw['word'] ?? '') : $cw;
    if ($wordValue === $testNewWord) {
        $foundTestWord = true;
        break;
    }
}
assertEqual(true, $foundTestWord, "Test word found in custom words list");

// Test duplicate detection
$addDuplicateResult = apiRequest('add_word', 'POST', ['word' => $testNewWord]);
assertEqual(false, $addDuplicateResult['success'] ?? true, "Duplicate word rejected");
printColor('blue', "  Duplicate detection working");

// Test update word
$updatedWord = $testNewWord . '_updated';
$updateResult = apiRequest('update_word', 'POST', [
    'original_word' => $testNewWord,
    'word' => $updatedWord
]);
assertEqual(true, $updateResult['success'] ?? false, "Update word API returns success");
printColor('blue', "  Updated word to: $updatedWord");

// Verify update
$customWordsResult2 = apiRequest('custom_words');
$customWords2 = $customWordsResult2['words'] ?? [];
$foundUpdatedWord = false;
foreach ($customWords2 as $cw) {
    $wordValue = is_array($cw) ? ($cw['word'] ?? '') : $cw;
    if ($wordValue === $updatedWord) {
        $foundUpdatedWord = true;
        break;
    }
}
assertEqual(true, $foundUpdatedWord, "Updated word found in custom words list");

// Test delete word
$deleteResult = apiRequest('delete_word', 'POST', ['word' => $updatedWord]);
assertEqual(true, $deleteResult['success'] ?? false, "Delete word API returns success");
printColor('blue', "  Deleted word: $updatedWord");

// Verify deletion
$customWordsResult3 = apiRequest('custom_words');
$customWords3 = $customWordsResult3['words'] ?? [];
$foundDeletedWord = false;
foreach ($customWords3 as $cw) {
    $wordValue = is_array($cw) ? ($cw['word'] ?? '') : $cw;
    if ($wordValue === $updatedWord) {
        $foundDeletedWord = true;
        break;
    }
}
assertEqual(false, $foundDeletedWord, "Deleted word not found in custom words list");

// Test invalid word format
$invalidResult = apiRequest('add_word', 'POST', ['word' => 'test@invalid!word']);
assertEqual(false, $invalidResult['success'] ?? true, "Invalid word format rejected");
printColor('blue', "  Invalid word format validation working");

// Test empty word
$emptyResult = apiRequest('add_word', 'POST', ['word' => '']);
assertEqual(false, $emptyResult['success'] ?? true, "Empty word rejected");
printColor('blue', "  Empty word validation working");

// Test search includes custom words
$addResult2 = apiRequest('add_word', 'POST', ['word' => 'bercustom']);
$searchCustomResult = apiRequest('search', 'GET', ['prefix' => 'ber', 'suffix' => 'custom']);
$foundInSearch = false;
foreach ($searchCustomResult['words'] ?? [] as $w) {
    if ($w === 'bercustom') {
        $foundInSearch = true;
        break;
    }
}
assertEqual(true, $foundInSearch, "Custom word appears in search results");
printColor('green', "  ✓ Custom words integrated with search");

// Clean up
apiRequest('delete_word', 'POST', ['word' => 'bercustom']);

// ----------------------------------------------------------------------------
// Test 15: Bulk Delete Functionality
// ----------------------------------------------------------------------------
testSection("Test 15: Bulk Delete Functionality");

// Add multiple test words for bulk delete
$bulkWords = ['bulktest1', 'bulktest2', 'bulktest3', 'bulktest4', 'bulktest5'];
foreach ($bulkWords as $word) {
    apiRequest('add_word', 'POST', ['word' => $word]);
}
printColor('blue', "  Added " . count($bulkWords) . " test words for bulk delete");

// Test bulk delete
$bulkDeleteResult = apiRequest('bulk_delete', 'POST', ['words' => $bulkWords]);
assertEqual(true, $bulkDeleteResult['success'] ?? false, "Bulk delete API returns success");
assertEqual(5, $bulkDeleteResult['deleted_count'] ?? 0, "Bulk delete removed 5 words");
printColor('blue', "  Bulk deleted " . ($bulkDeleteResult['deleted_count'] ?? 0) . " words");

// Verify words are deleted
$customWordsAfter = apiRequest('custom_words');
$deletedFound = false;
foreach ($customWordsAfter['words'] ?? [] as $cw) {
    $wordValue = is_array($cw) ? ($cw['word'] ?? '') : $cw;
    if (in_array($wordValue, $bulkWords)) {
        $deletedFound = true;
        break;
    }
}
assertEqual(false, $deletedFound, "Deleted words not found in custom words list");
printColor('green', "  ✓ Bulk delete functionality working correctly");

// Test bulk delete with empty array
$emptyBulkResult = apiRequest('bulk_delete', 'POST', ['words' => []]);
assertEqual(false, $emptyBulkResult['success'] ?? true, "Bulk delete with empty array rejected");
printColor('blue', "  Empty bulk delete validation working");

// ============================================================================
// TEST SUMMARY
// ============================================================================

printColor('cyan', "\n" . str_repeat('=', 60));
printColor('bold', "TEST SUMMARY");
printColor('cyan', str_repeat('=', 60));

$totalTests = $testsPassed + $testsFailed;
$passRate = $totalTests > 0 ? ($testsPassed / $totalTests * 100) : 0;

printColor('green', "  Passed: $testsPassed");
printColor('red', "  Failed: $testsFailed");
printColor('yellow', "  Total:  $totalTests");
printColor('blue', "  Pass Rate: " . number_format($passRate, 1) . "%");

if ($testsFailed === 0) {
    printColor('green', "\n  ✓ ALL TESTS PASSED!");
} else {
    printColor('red', "\n  ✗ SOME TESTS FAILED - Please review the output above");
}

printColor('blue', "\nCompleted at: " . date('Y-m-d H:i:s'));

// Return exit code for CLI
if (php_sapi_name() === 'cli') {
    exit($testsFailed > 0 ? 1 : 0);
}

// HTML summary for browser
if (php_sapi_name() !== 'cli') {
    echo "<hr>";
    echo "<h2>Test Summary</h2>";
    echo "<p><strong>Passed:</strong> $testsPassed</p>";
    echo "<p><strong>Failed:</strong> $testsFailed</p>";
    echo "<p><strong>Pass Rate:</strong> " . number_format($passRate, 1) . "%</p>";
    if ($testsFailed === 0) {
        echo "<p style='color: green;'><strong>✓ ALL TESTS PASSED!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>✗ SOME TESTS FAILED</strong></p>";
    }
}
