<?php
/**
 * Sambung Kata - Backend API
 * Optimized word search with session-based exclusion list
 * No authentication required - open access
 */

// Configuration
if (!defined('WORD_FILE')) {
    define('WORD_FILE', __DIR__ . DIRECTORY_SEPARATOR . 'indolist_1.0.0.txt');
}
if (!defined('CACHE_DIR')) {
    define('CACHE_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'cache');
}
if (!defined('CACHE_FILE')) {
    define('CACHE_FILE', CACHE_DIR . DIRECTORY_SEPARATOR . 'words_index.json');
}
if (!defined('CUSTOM_WORDS_FILE')) {
    define('CUSTOM_WORDS_FILE', CACHE_DIR . DIRECTORY_SEPARATOR . 'custom_words.json');
}
if (!defined('CACHE_DURATION')) {
    define('CACHE_DURATION', 3600); // 1 hour
}
if (!defined('MAX_SEARCH_RESULTS')) {
    define('MAX_SEARCH_RESULTS', 5000);
}
if (!defined('MEMORY_LIMIT')) {
    define('MEMORY_LIMIT', '256M');
}

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('memory_limit', MEMORY_LIMIT);

// Start session for exclusion list
session_start();

// Initialize session exclusion list
if (!isset($_SESSION['excluded_words'])) {
    $_SESSION['excluded_words'] = [];
}

// Ensure cache directory exists
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

/**
 * API Response Helper
 */
function jsonResponse($data, $statusCode = 200) {
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Validate and sanitize input
 */
function sanitizeInput($input, $maxLength = 50) {
    if (!is_string($input)) {
        return '';
    }
    return substr(trim($input), 0, $maxLength);
}

/**
 * Load words from file with caching
 */
function loadWords() {
    static $words = null;
    
    if ($words !== null) {
        return $words;
    }

    // Try cache first
    if (file_exists(CACHE_FILE) && (time() - filemtime(CACHE_FILE)) < CACHE_DURATION) {
        $content = file_get_contents(CACHE_FILE);
        $data = json_decode($content, true);
        if (isset($data['words']) && is_array($data['words'])) {
            $words = $data['words'];
            return $words;
        }
    }

    // Load from file
    if (!file_exists(WORD_FILE)) {
        throw new Exception("Word file not found: " . WORD_FILE);
    }

    $lines = file(WORD_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        throw new Exception("Failed to read word file");
    }

    $words = [];
    $seen = [];
    foreach ($lines as $line) {
        $word = trim($line);
        if ($word === '' || isset($seen[$word])) {
            continue;
        }
        $seen[$word] = true;
        $words[] = $word;
    }

    sort($words, SORT_STRING | SORT_FLAG_CASE);

    // Save cache
    $cacheData = [
        'words' => $words,
        'count' => count($words),
        'timestamp' => time()
    ];
    file_put_contents(CACHE_FILE, json_encode($cacheData, JSON_UNESCAPED_UNICODE), LOCK_EX);

    return $words;
}

/**
 * Load custom words
 */
function loadCustomWords() {
    static $customWords = null;
    
    if ($customWords !== null) {
        return $customWords;
    }

    if (!file_exists(CUSTOM_WORDS_FILE)) {
        $customWords = [];
        return $customWords;
    }

    $content = file_get_contents(CUSTOM_WORDS_FILE);
    $data = json_decode($content, true);
    $customWords = is_array($data) ? $data : [];
    return $customWords;
}

/**
 * Save custom words
 */
function saveCustomWords($words) {
    $json = json_encode($words, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return file_put_contents(CUSTOM_WORDS_FILE, $json, LOCK_EX) !== false;
}

/**
 * Get all words including custom words
 */
function getAllWords() {
    static $allWords = null;
    
    if ($allWords !== null) {
        return $allWords;
    }

    $baseWords = loadWords();
    $customWords = loadCustomWords();
    $customWordList = array_column($customWords, 'word');
    
    $allWords = array_merge($baseWords, $customWordList);
    sort($allWords, SORT_STRING | SORT_FLAG_CASE);

    return $allWords;
}

/**
 * Search words by prefix and/or suffix
 */
function searchWords($prefix = '', $suffix = '', $excludeList = [], $limit = MAX_SEARCH_RESULTS) {
    $words = getAllWords();
    $prefix = trim(strtolower($prefix));
    $suffix = trim(strtolower($suffix));
    $excludeSet = array_flip($excludeList);

    if ($prefix === '' && $suffix === '') {
        $results = [];
        foreach ($words as $word) {
            if (!isset($excludeSet[$word])) {
                $results[] = $word;
                if (count($results) >= $limit) break;
            }
        }
        return $results;
    }

    $results = [];
    $prefixLen = strlen($prefix);
    $suffixLen = strlen($suffix);

    foreach ($words as $word) {
        if (isset($excludeSet[$word])) {
            continue;
        }

        $lowerWord = strtolower($word);

        if ($prefix !== '' && substr($lowerWord, 0, $prefixLen) !== $prefix) {
            continue;
        }

        if ($suffix !== '' && substr($lowerWord, -$suffixLen) !== $suffix) {
            continue;
        }

        $results[] = $word;

        if (count($results) >= $limit) {
            break;
        }
    }

    return $results;
}

/**
 * Get random words
 */
function getRandomWords($count = 10, $excludeList = []) {
    $words = getAllWords();
    $excludeSet = array_flip($excludeList);

    $availableWords = array_filter($words, function($word) use ($excludeSet) {
        return !isset($excludeSet[$word]);
    });

    if (empty($availableWords)) {
        return [];
    }

    $count = min($count, count($availableWords));
    $keys = array_rand($availableWords, $count);

    if (!is_array($keys)) {
        return [$availableWords[$keys]];
    }

    $result = [];
    foreach ($keys as $key) {
        $result[] = $availableWords[$key];
    }

    return $result;
}

/**
 * Clear cache
 */
function clearCache() {
    if (file_exists(CACHE_FILE)) {
        unlink(CACHE_FILE);
    }
}

// Handle CORS preflight
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonResponse(['status' => 'ok']);
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');

try {
    switch ($action) {
        /**
         * GET /api.php?action=list
         */
        case 'list':
            $prefix = sanitizeInput($_GET['prefix'] ?? '');
            $suffix = sanitizeInput($_GET['suffix'] ?? '');
            $limit = min((int)($_GET['limit'] ?? MAX_SEARCH_RESULTS), MAX_SEARCH_RESULTS);
            $excludeList = $_SESSION['excluded_words'] ?? [];

            $words = searchWords($prefix, $suffix, $excludeList, $limit);

            jsonResponse([
                'success' => true,
                'words' => $words,
                'count' => count($words),
                'total' => count(getAllWords()),
                'excluded_count' => count($excludeList),
                'filters' => ['prefix' => $prefix, 'suffix' => $suffix]
            ]);
            break;

        /**
         * GET /api.php?action=search
         */
        case 'search':
            $prefix = sanitizeInput($_GET['prefix'] ?? '');
            $suffix = sanitizeInput($_GET['suffix'] ?? '');
            $limit = min((int)($_GET['limit'] ?? MAX_SEARCH_RESULTS), MAX_SEARCH_RESULTS);
            $excludeList = $_SESSION['excluded_words'] ?? [];

            $words = searchWords($prefix, $suffix, $excludeList, $limit);

            jsonResponse([
                'success' => true,
                'words' => $words,
                'count' => count($words),
                'total' => count(getAllWords()),
                'excluded_count' => count($excludeList),
                'filters' => ['prefix' => $prefix, 'suffix' => $suffix]
            ]);
            break;

        /**
         * GET /api.php?action=stats
         */
        case 'stats':
            $words = loadWords();
            $totalWords = count($words);
            $customWords = loadCustomWords();

            $lengthDist = [];
            $letterDist = [];

            foreach ($words as $word) {
                $len = strlen($word);
                $lengthDist[$len] = ($lengthDist[$len] ?? 0) + 1;
                $firstChar = strtolower($word[0]);
                if (ctype_alpha($firstChar)) {
                    $letterDist[$firstChar] = ($letterDist[$firstChar] ?? 0) + 1;
                }
            }

            ksort($lengthDist);
            arsort($letterDist);

            jsonResponse([
                'success' => true,
                'total_words' => $totalWords,
                'custom_words' => count($customWords),
                'excluded_words' => count($_SESSION['excluded_words'] ?? []),
                'length_distribution' => array_slice($lengthDist, 0, 20, true),
                'letter_distribution' => array_slice($letterDist, 10, true)
            ]);
            break;

        /**
         * GET /api.php?action=random
         */
        case 'random':
            $count = min((int)($_GET['count'] ?? 10), 100);
            $excludeList = $_SESSION['excluded_words'] ?? [];

            $words = getRandomWords($count, $excludeList);

            jsonResponse([
                'success' => true,
                'words' => $words,
                'count' => count($words)
            ]);
            break;

        /**
         * POST /api.php?action=exclude
         */
        case 'exclude':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $word = sanitizeInput($input['word'] ?? '');
            $words = $input['words'] ?? null;

            if ($words !== null && is_array($words)) {
                $words = array_map('sanitizeInput', $words);
                $added = 0;
                foreach ($words as $w) {
                    if ($w !== '' && !in_array($w, $_SESSION['excluded_words'])) {
                        $_SESSION['excluded_words'][] = $w;
                        $added++;
                    }
                }
                jsonResponse([
                    'success' => true,
                    'added' => $added,
                    'total_excluded' => count($_SESSION['excluded_words'])
                ]);
            } elseif ($word !== '') {
                if (!in_array($word, $_SESSION['excluded_words'])) {
                    $_SESSION['excluded_words'][] = $word;
                }
                jsonResponse([
                    'success' => true,
                    'word' => $word,
                    'total_excluded' => count($_SESSION['excluded_words'])
                ]);
            } else {
                jsonResponse(['success' => false, 'error' => 'No word provided'], 400);
            }
            break;

        /**
         * POST /api.php?action=unexclude
         */
        case 'unexclude':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $word = sanitizeInput($input['word'] ?? '');

            if ($word !== '') {
                $key = array_search($word, $_SESSION['excluded_words']);
                if ($key !== false) {
                    unset($_SESSION['excluded_words'][$key]);
                    $_SESSION['excluded_words'] = array_values($_SESSION['excluded_words']);
                }
                jsonResponse([
                    'success' => true,
                    'word' => $word,
                    'total_excluded' => count($_SESSION['excluded_words'])
                ]);
            } else {
                jsonResponse(['success' => false, 'error' => 'No word provided'], 400);
            }
            break;

        /**
         * POST /api.php?action=reset
         */
        case 'reset':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $_SESSION['excluded_words'] = [];

            jsonResponse([
                'success' => true,
                'message' => 'Exclusion list cleared',
                'total_excluded' => 0
            ]);
            break;

        /**
         * GET /api.php?action=excluded
         */
        case 'excluded':
            jsonResponse([
                'success' => true,
                'words' => $_SESSION['excluded_words'] ?? [],
                'count' => count($_SESSION['excluded_words'] ?? [])
            ]);
            break;

        /**
         * GET /api.php?action=custom_words
         */
        case 'custom_words':
            $customWords = loadCustomWords();
            jsonResponse([
                'success' => true,
                'words' => array_column($customWords, 'word'),
                'count' => count($customWords)
            ]);
            break;

        /**
         * POST /api.php?action=add_word
         */
        case 'add_word':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $word = sanitizeInput($input['word'] ?? '', 100);
            $metadata = $input['metadata'] ?? [];

            if (empty($word)) {
                jsonResponse(['success' => false, 'error' => 'Word cannot be empty'], 400);
            }

            if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $word)) {
                jsonResponse(['success' => false, 'error' => 'Invalid word format'], 400);
            }

            $customWords = loadCustomWords();

            foreach ($customWords as $existing) {
                if (strtolower($existing['word']) === strtolower($word)) {
                    jsonResponse(['success' => false, 'error' => 'Word already exists'], 400);
                }
            }

            $baseWords = loadWords();
            foreach ($baseWords as $existing) {
                if (strtolower($existing) === strtolower($word)) {
                    jsonResponse(['success' => false, 'error' => 'Word exists in base database'], 400);
                }
            }

            $newWord = [
                'word' => $word,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'metadata' => $metadata
            ];

            $customWords[] = $newWord;
            saveCustomWords($customWords);
            clearCache();

            jsonResponse([
                'success' => true,
                'message' => 'Word added successfully',
                'word' => $word,
                'total_custom' => count($customWords)
            ]);
            break;

        /**
         * POST /api.php?action=update_word
         */
        case 'update_word':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $originalWord = sanitizeInput($input['original_word'] ?? '', 100);
            $newWord = sanitizeInput($input['word'] ?? '', 100);
            $metadata = $input['metadata'] ?? [];

            if (empty($originalWord) || empty($newWord)) {
                jsonResponse(['success' => false, 'error' => 'Word cannot be empty'], 400);
            }

            if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $newWord)) {
                jsonResponse(['success' => false, 'error' => 'Invalid word format'], 400);
            }

            $customWords = loadCustomWords();
            $found = false;

            foreach ($customWords as &$existing) {
                if (strtolower($existing['word']) === strtolower($originalWord)) {
                    foreach ($customWords as $check) {
                        if (strtolower($check['word']) === strtolower($newWord) &&
                            strtolower($check['word']) !== strtolower($originalWord)) {
                            jsonResponse(['success' => false, 'error' => 'New word already exists'], 400);
                        }
                    }

                    $existing['word'] = $newWord;
                    $existing['updated_at'] = date('Y-m-d H:i:s');
                    if (!empty($metadata)) {
                        $existing['metadata'] = array_merge($existing['metadata'] ?? [], $metadata);
                    }
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                jsonResponse(['success' => false, 'error' => 'Word not found'], 404);
            }

            saveCustomWords($customWords);
            clearCache();

            jsonResponse([
                'success' => true,
                'message' => 'Word updated successfully',
                'word' => $newWord,
                'total_custom' => count($customWords)
            ]);
            break;

        /**
         * POST /api.php?action=delete_word
         */
        case 'delete_word':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $word = sanitizeInput($input['word'] ?? '', 100);

            if (empty($word)) {
                jsonResponse(['success' => false, 'error' => 'Word cannot be empty'], 400);
            }

            $customWords = loadCustomWords();
            $originalCount = count($customWords);

            $customWords = array_filter($customWords, function($w) use ($word) {
                return strtolower($w['word']) !== strtolower($word);
            });
            $customWords = array_values($customWords);

            if (count($customWords) === $originalCount) {
                jsonResponse(['success' => false, 'error' => 'Word not found'], 404);
            }

            saveCustomWords($customWords);
            clearCache();

            jsonResponse([
                'success' => true,
                'message' => 'Word deleted successfully',
                'deleted' => $word,
                'total_custom' => count($customWords)
            ]);
            break;

        /**
         * POST /api.php?action=bulk_delete
         */
        case 'bulk_delete':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $words = $input['words'] ?? [];

            if (empty($words) || !is_array($words)) {
                jsonResponse(['success' => false, 'error' => 'No words provided'], 400);
            }

            $sanitizedWords = array_map(function($w) {
                return sanitizeInput($w, 100);
            }, $words);

            $customWords = loadCustomWords();
            $deletedWords = [];
            $wordsToDelete = array_map('strtolower', array_map('trim', $sanitizedWords));

            $customWords = array_filter($customWords, function($w) use ($wordsToDelete, &$deletedWords) {
                $lowerWord = strtolower($w['word']);
                if (in_array($lowerWord, $wordsToDelete)) {
                    $deletedWords[] = $w['word'];
                    return false;
                }
                return true;
            });
            $customWords = array_values($customWords);

            if (count($deletedWords) === 0) {
                jsonResponse(['success' => false, 'error' => 'No matching words found'], 404);
            }

            saveCustomWords($customWords);
            clearCache();

            jsonResponse([
                'success' => true,
                'message' => 'Words deleted successfully',
                'deleted' => $deletedWords,
                'deleted_count' => count($deletedWords),
                'total_custom' => count($customWords)
            ]);
            break;

        /**
         * POST /api.php?action=clear_cache
         */
        case 'clear_cache':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            clearCache();

            jsonResponse([
                'success' => true,
                'message' => 'Cache cleared successfully'
            ]);
            break;

        /**
         * GET /api.php?action=health
         */
        case 'health':
            jsonResponse([
                'success' => true,
                'status' => 'healthy',
                'timestamp' => time(),
                'checks' => [
                    'word_file' => file_exists(WORD_FILE) ? 'ok' : 'missing',
                    'cache_dir_writable' => is_writable(CACHE_DIR) ? 'ok' : 'not writable',
                    'memory_limit' => ini_get('memory_limit')
                ]
            ]);
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'Invalid action',
                'available_actions' => [
                    'list', 'search', 'stats', 'random',
                    'exclude', 'unexclude', 'reset',
                    'excluded', 'custom_words',
                    'add_word', 'update_word', 'delete_word', 'bulk_delete',
                    'clear_cache', 'health'
                ]
            ], 400);
    }

} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'error' => $e->getMessage()
    ], 500);
}
