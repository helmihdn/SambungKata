<?php
/**
 * Sambung Kata - Backend API
 * Optimized word search with session-based exclusion list
 * 
 * Features:
 * - Efficient string matching for prefix/suffix searches
 * - Session-based exclusion list for used words
 * - File caching for optimized performance
 * - Memory-efficient word loading
 */

// Configuration (define before test includes)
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

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set memory limit
ini_set('memory_limit', MEMORY_LIMIT);

// Start session for exclusion list management (only if not in test mode with output)
if (!defined('TEST_MODE') && session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize session exclusion list if not exists
if (!isset($_SESSION['excluded_words'])) {
    $_SESSION['excluded_words'] = [];
}

// Ensure cache directory exists
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

/**
 * Word Database Manager
 * Handles loading, caching, and searching of words
 */
class WordDatabase {
    private $wordFile;
    private $cacheFile;
    private $cacheDuration;
    private $words = null;
    private $prefixIndex = [];
    private $suffixIndex = [];
    private $indexBuilt = false;
    
    public function __construct($wordFile, $cacheFile, $cacheDuration) {
        $this->wordFile = $wordFile;
        $this->cacheFile = $cacheFile;
        $this->cacheDuration = $cacheDuration;
    }
    
    /**
     * Load words with caching support
     * Uses memory-efficient line-by-line reading
     */
    public function loadWords() {
        // Return cached words if already loaded
        if ($this->words !== null) {
            return $this->words;
        }
        
        // Try to load from file cache
        $cachedData = $this->loadFromCache();
        if ($cachedData !== false) {
            $this->words = $cachedData['words'];
            return $this->words;
        }
        
        // Load from file with optimized reading
        $this->words = $this->loadFromFileOptimized();
        
        // Save to cache
        $this->saveToCache($this->words);
        
        return $this->words;
    }
    
    /**
     * Load words from cache file
     */
    private function loadFromCache() {
        if (!file_exists($this->cacheFile)) {
            return false;
        }
        
        $cacheAge = time() - filemtime($this->cacheFile);
        if ($cacheAge > $this->cacheDuration) {
            return false;
        }
        
        $content = file_get_contents($this->cacheFile);
        if ($content === false) {
            return false;
        }
        
        $data = json_decode($content, true);
        if (!isset($data['words']) || !is_array($data['words'])) {
            return false;
        }
        
        return $data;
    }
    
    /**
     * Optimized file loading using file() with FILE_IGNORE_NEW_LINES
     * More memory efficient than reading entire file at once
     */
    private function loadFromFileOptimized() {
        if (!file_exists($this->wordFile)) {
            throw new Exception("Word file not found: {$this->wordFile}");
        }
        
        // Use file() for memory-efficient line-by-line reading
        $lines = file($this->wordFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        if ($lines === false) {
            throw new Exception("Failed to read word file");
        }
        
        // Clean and deduplicate words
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
        
        // Sort for consistent results and binary search support
        sort($words, SORT_STRING | SORT_FLAG_CASE);
        
        return $words;
    }
    
    /**
     * Save words to cache file
     */
    private function saveToCache($words) {
        $data = [
            'words' => $words,
            'count' => count($words),
            'timestamp' => time(),
            'version' => '1.0'
        ];
        
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        file_put_contents($this->cacheFile, $json, LOCK_EX);
    }
    
    /**
     * Build prefix and suffix index for faster searching
     */
    private function buildIndex($words) {
        if ($this->indexBuilt) {
            return;
        }
        
        $this->prefixIndex = [];
        $this->suffixIndex = [];
        
        foreach ($words as $word) {
            $lower = strtolower($word);
            
            // Index first 5 characters for prefix
            for ($i = 1; $i <= min(5, strlen($lower)); $i++) {
                $prefix = substr($lower, 0, $i);
                if (!isset($this->prefixIndex[$prefix])) {
                    $this->prefixIndex[$prefix] = [];
                }
                $this->prefixIndex[$prefix][] = $word;
            }
            
            // Index last 5 characters for suffix
            for ($i = 1; $i <= min(5, strlen($lower)); $i++) {
                $suffix = substr($lower, -$i);
                if (!isset($this->suffixIndex[$suffix])) {
                    $this->suffixIndex[$suffix] = [];
                }
                $this->suffixIndex[$suffix][] = $word;
            }
        }
        
        $this->indexBuilt = true;
    }
    
    /**
     * Search words by prefix and suffix with exclusion support
     * Uses efficient string matching
     */
    public function search($prefix = '', $suffix = '', $excludeList = [], $limit = MAX_SEARCH_RESULTS) {
        $words = $this->loadWords();
        $prefix = trim(strtolower($prefix));
        $suffix = trim(strtolower($suffix));
        $excludeSet = array_flip($excludeList); // O(1) lookup
        
        // If no filters, return all words (excluding excluded)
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
        
        // Use index for faster search if available
        if ($this->indexBuilt && $prefix !== '' && strlen($prefix) <= 5) {
            $candidateWords = $this->prefixIndex[$prefix] ?? $words;
        } else {
            $candidateWords = $words;
        }
        
        $results = [];
        $prefixLen = strlen($prefix);
        $suffixLen = strlen($suffix);
        
        foreach ($candidateWords as $word) {
            // Skip excluded words
            if (isset($excludeSet[$word])) {
                continue;
            }
            
            $lowerWord = strtolower($word);
            
            // Check prefix match
            if ($prefix !== '' && substr($lowerWord, 0, $prefixLen) !== $prefix) {
                continue;
            }
            
            // Check suffix match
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
     * Get word count
     */
    public function getCount() {
        $words = $this->loadWords();
        return count($words);
    }
    
    /**
     * Get random words
     */
    public function getRandom($count = 10, $excludeList = []) {
        $words = $this->loadWords();
        $excludeSet = array_flip($excludeList);
        
        // Filter out excluded words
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
    public function clearCache() {
        if (file_exists($this->cacheFile)) {
            unlink($this->cacheFile);
        }
        $this->words = null;
        $this->indexBuilt = false;
    }
}

/**
 * Session Manager for Exclusion List
 */
class ExclusionManager {
    private $sessionKey = 'excluded_words';
    
    public function __construct() {
        if (!defined('TEST_MODE') && session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = [];
        }
    }
    
    /**
     * Get all excluded words
     */
    public function getExcluded() {
        return $_SESSION[$this->sessionKey] ?? [];
    }
    
    /**
     * Add word to exclusion list
     */
    public function add($word) {
        $word = trim($word);
        if ($word !== '' && !in_array($word, $_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey][] = $word;
            return true;
        }
        return false;
    }
    
    /**
     * Add multiple words to exclusion list
     */
    public function addMultiple($words) {
        $added = 0;
        foreach ($words as $word) {
            if ($this->add($word)) {
                $added++;
            }
        }
        return $added;
    }
    
    /**
     * Remove word from exclusion list
     */
    public function remove($word) {
        $key = array_search($word, $_SESSION[$this->sessionKey]);
        if ($key !== false) {
            unset($_SESSION[$this->sessionKey][$key]);
            $_SESSION[$this->sessionKey] = array_values($_SESSION[$this->sessionKey]);
            return true;
        }
        return false;
    }
    
    /**
     * Check if word is excluded
     */
    public function isExcluded($word) {
        return in_array($word, $_SESSION[$this->sessionKey]);
    }
    
    /**
     * Clear all excluded words
     */
    public function clear() {
        $_SESSION[$this->sessionKey] = [];
        return true;
    }
    
    /**
     * Get count of excluded words
     */
    public function getCount() {
        return count($_SESSION[$this->sessionKey]);
    }
}

/**
 * API Response Helper
 */
function jsonResponse($data, $statusCode = 200) {
    // Only send headers if not in test mode and headers not sent
    if (!defined('TEST_MODE') && !headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    // Only exit in non-test mode
    if (!defined('TEST_MODE')) {
        exit;
    }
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

// Initialize components
$db = new WordDatabase(WORD_FILE, CACHE_FILE, CACHE_DURATION);
$exclusionManager = new ExclusionManager();

// Handle CORS preflight (only in non-test mode)
if (!defined('TEST_MODE') && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonResponse(['status' => 'ok']);
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');

try {
    switch ($action) {
        /**
         * GET /api.php?action=list
         * Returns all words (excluding excluded words)
         */
        case 'list':
            $prefix = sanitizeInput($_GET['prefix'] ?? '');
            $suffix = sanitizeInput($_GET['suffix'] ?? '');
            $limit = min((int)($_GET['limit'] ?? MAX_SEARCH_RESULTS), MAX_SEARCH_RESULTS);
            $excludeList = $exclusionManager->getExcluded();
            
            $words = $db->search($prefix, $suffix, $excludeList, $limit);
            
            jsonResponse([
                'success' => true,
                'words' => $words,
                'count' => count($words),
                'total' => $db->getCount(),
                'excluded_count' => $exclusionManager->getCount(),
                'filters' => [
                    'prefix' => $prefix,
                    'suffix' => $suffix
                ]
            ]);
            break;
            
        /**
         * GET /api.php?action=search
         * Search words by prefix and/or suffix
         */
        case 'search':
            $prefix = sanitizeInput($_GET['prefix'] ?? '');
            $suffix = sanitizeInput($_GET['suffix'] ?? '');
            $limit = min((int)($_GET['limit'] ?? MAX_SEARCH_RESULTS), MAX_SEARCH_RESULTS);
            $excludeList = $exclusionManager->getExcluded();
            
            $words = $db->search($prefix, $suffix, $excludeList, $limit);
            
            jsonResponse([
                'success' => true,
                'words' => $words,
                'count' => count($words),
                'total' => $db->getCount(),
                'excluded_count' => $exclusionManager->getCount(),
                'filters' => [
                    'prefix' => $prefix,
                    'suffix' => $suffix
                ]
            ]);
            break;
            
        /**
         * GET /api.php?action=stats
         * Get database and session statistics
         */
        case 'stats':
            $words = $db->loadWords();
            $totalWords = count($words);
            
            // Calculate statistics
            $lengthDist = [];
            $letterDist = [];
            
            foreach ($words as $word) {
                // Length distribution
                $len = strlen($word);
                $lengthDist[$len] = ($lengthDist[$len] ?? 0) + 1;
                
                // First letter distribution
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
                'excluded_words' => $exclusionManager->getCount(),
                'available_words' => $totalWords - $exclusionManager->getCount(),
                'length_distribution' => array_slice($lengthDist, 0, 20, true),
                'letter_distribution' => array_slice($letterDist, 10, true),
                'cache_file' => file_exists(CACHE_FILE) ? 'exists' : 'not exists',
                'cache_age' => file_exists(CACHE_FILE) ? time() - filemtime(CACHE_FILE) : null
            ]);
            break;
            
        /**
         * GET /api.php?action=random
         * Get random words
         */
        case 'random':
            $count = min((int)($_GET['count'] ?? 10), 100);
            $excludeList = $exclusionManager->getExcluded();
            
            $words = $db->getRandom($count, $excludeList);
            
            jsonResponse([
                'success' => true,
                'words' => $words,
                'count' => count($words)
            ]);
            break;
            
        /**
         * POST /api.php?action=exclude
         * Add word(s) to exclusion list
         */
        case 'exclude':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $word = sanitizeInput($input['word'] ?? '');
            $words = $input['words'] ?? null;
            
            if ($words !== null && is_array($words)) {
                // Add multiple words
                $words = array_map('sanitizeInput', $words);
                $added = $exclusionManager->addMultiple($words);
                
                jsonResponse([
                    'success' => true,
                    'added' => $added,
                    'total_excluded' => $exclusionManager->getCount()
                ]);
            } elseif ($word !== '') {
                // Add single word
                $added = $exclusionManager->add($word);
                
                jsonResponse([
                    'success' => $added,
                    'word' => $word,
                    'total_excluded' => $exclusionManager->getCount()
                ]);
            } else {
                jsonResponse(['success' => false, 'error' => 'No word provided'], 400);
            }
            break;
            
        /**
         * POST /api.php?action=unexclude
         * Remove word from exclusion list
         */
        case 'unexclude':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $word = sanitizeInput($input['word'] ?? '');
            
            if ($word !== '') {
                $removed = $exclusionManager->remove($word);
                
                jsonResponse([
                    'success' => $removed,
                    'word' => $word,
                    'total_excluded' => $exclusionManager->getCount()
                ]);
            } else {
                jsonResponse(['success' => false, 'error' => 'No word provided'], 400);
            }
            break;
            
        /**
         * POST /api.php?action=reset
         * Clear all excluded words
         */
        case 'reset':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }
            
            $exclusionManager->clear();
            
            jsonResponse([
                'success' => true,
                'message' => 'Exclusion list cleared',
                'total_excluded' => 0
            ]);
            break;
            
        /**
         * GET /api.php?action=excluded
         * Get all excluded words
         */
        case 'excluded':
            jsonResponse([
                'success' => true,
                'words' => $exclusionManager->getExcluded(),
                'count' => $exclusionManager->getCount()
            ]);
            break;

        /**
         * GET /api.php?action=custom_words
         * Get all custom words
         */
        case 'custom_words':
            $customWords = $db->loadCustomWords();
            jsonResponse([
                'success' => true,
                'words' => $customWords,
                'count' => count($customWords)
            ]);
            break;

        /**
         * POST /api.php?action=add_word
         * Add a new custom word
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

            // Validate word format (letters, numbers, hyphens, spaces only)
            if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $word)) {
                jsonResponse(['success' => false, 'error' => 'Invalid word format. Only letters, numbers, hyphens, and spaces allowed.'], 400);
            }

            $result = $db->addWord($word, $metadata);

            if ($result['success']) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Word added successfully',
                    'word' => $result['word'],
                    'total_custom' => $result['total']
                ]);
            } else {
                jsonResponse($result, 400);
            }
            break;

        /**
         * POST /api.php?action=update_word
         * Update an existing custom word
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

            // Validate word format
            if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $newWord)) {
                jsonResponse(['success' => false, 'error' => 'Invalid word format. Only letters, numbers, hyphens, and spaces allowed.'], 400);
            }

            $result = $db->updateWord($originalWord, $newWord, $metadata);

            if ($result['success']) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Word updated successfully',
                    'word' => $result['word'],
                    'total_custom' => $result['total']
                ]);
            } else {
                jsonResponse($result, 400);
            }
            break;

        /**
         * POST /api.php?action=delete_word
         * Delete a custom word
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

            $result = $db->deleteWord($word);

            if ($result['success']) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Word deleted successfully',
                    'deleted' => $result['deleted'],
                    'total_custom' => $result['total']
                ]);
            } else {
                jsonResponse($result, 404);
            }
            break;

        /**
         * POST /api.php?action=bulk_delete
         * Delete multiple custom words (bulk delete)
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

            // Sanitize all words
            $sanitizedWords = array_map(function($w) {
                return sanitizeInput($w, 100);
            }, $words);

            $result = $db->deleteWords($sanitizedWords);

            if ($result['success']) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Words deleted successfully',
                    'deleted' => $result['deleted'],
                    'deleted_count' => $result['deleted_count'],
                    'total_custom' => $result['total']
                ]);
            } else {
                jsonResponse($result, 404);
            }
            break;

        /**
         * POST /api.php?action=clear_cache
         * Clear word cache
         */
        case 'clear_cache':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }
            
            $db->clearCache();
            
            jsonResponse([
                'success' => true,
                'message' => 'Cache cleared successfully'
            ]);
            break;
            
        /**
         * GET /api.php?action=health
         * Health check endpoint
         */
        case 'health':
            $wordFileExists = file_exists(WORD_FILE);
            $cacheDirWritable = is_writable(CACHE_DIR);
            
            jsonResponse([
                'success' => true,
                'status' => 'healthy',
                'timestamp' => time(),
                'checks' => [
                    'word_file' => $wordFileExists ? 'ok' : 'missing',
                    'cache_dir_writable' => $cacheDirWritable ? 'ok' : 'not writable',
                    'session_active' => session_status() === PHP_SESSION_ACTIVE ? 'ok' : 'inactive',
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
