<?php
/**
 * Sambung Kata - Core Classes
 * Extracted from api.php for test usage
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
    define('CACHE_DURATION', 3600);
}
if (!defined('MAX_SEARCH_RESULTS')) {
    define('MAX_SEARCH_RESULTS', 5000);
}

// Ensure cache directory exists
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

/**
 * Word Database Manager
 */
class WordDatabase {
    private $wordFile;
    private $cacheFile;
    private $customWordsFile;
    private $cacheDuration;
    private $words = null;
    private $customWords = null;
    private $allWords = null;
    
    public function __construct($wordFile, $cacheFile, $cacheDuration) {
        $this->wordFile = $wordFile;
        $this->cacheFile = $cacheFile;
        $this->cacheDuration = $cacheDuration;
        $this->customWordsFile = CUSTOM_WORDS_FILE;
    }
    
    /**
     * Load custom words from JSON file
     */
    public function loadCustomWords() {
        if ($this->customWords !== null) {
            return $this->customWords;
        }
        
        if (!file_exists($this->customWordsFile)) {
            $this->customWords = [];
            return $this->customWords;
        }
        
        $content = file_get_contents($this->customWordsFile);
        if ($content === false) {
            $this->customWords = [];
            return $this->customWords;
        }
        
        $data = json_decode($content, true);
        $this->customWords = is_array($data) ? $data : [];
        return $this->customWords;
    }
    
    /**
     * Save custom words to JSON file
     */
    public function saveCustomWords($words) {
        $this->customWords = $words;
        $json = json_encode($words, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return file_put_contents($this->customWordsFile, $json, LOCK_EX) !== false;
    }
    
    /**
     * Add a new custom word
     */
    public function addWord($word, $metadata = []) {
        $word = trim($word);
        if (empty($word)) {
            return ['success' => false, 'error' => 'Word cannot be empty'];
        }
        
        $customWords = $this->loadCustomWords();
        
        // Check for duplicates (case-insensitive)
        foreach ($customWords as $existing) {
            if (strtolower($existing['word']) === strtolower($word)) {
                return ['success' => false, 'error' => 'Word already exists in custom words'];
            }
        }
        
        // Also check base words
        $baseWords = $this->loadWords();
        foreach ($baseWords as $existing) {
            if (strtolower($existing) === strtolower($word)) {
                return ['success' => false, 'error' => 'Word already exists in base database'];
            }
        }
        
        $newWord = [
            'word' => $word,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'metadata' => $metadata
        ];
        
        $customWords[] = $newWord;
        $this->saveCustomWords($customWords);
        $this->clearCache();
        
        return ['success' => true, 'word' => $newWord, 'total' => count($customWords)];
    }
    
    /**
     * Update an existing custom word
     */
    public function updateWord($originalWord, $newWord, $metadata = []) {
        $originalWord = trim($originalWord);
        $newWord = trim($newWord);
        
        if (empty($originalWord) || empty($newWord)) {
            return ['success' => false, 'error' => 'Word cannot be empty'];
        }
        
        $customWords = $this->loadCustomWords();
        $found = false;
        
        foreach ($customWords as &$existing) {
            if (strtolower($existing['word']) === strtolower($originalWord)) {
                // Check if new word conflicts with other custom words
                foreach ($customWords as $check) {
                    if (strtolower($check['word']) === strtolower($newWord) && 
                        strtolower($check['word']) !== strtolower($originalWord)) {
                        return ['success' => false, 'error' => 'New word already exists'];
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
            return ['success' => false, 'error' => 'Word not found in custom words'];
        }
        
        $this->saveCustomWords($customWords);
        $this->clearCache();
        
        return ['success' => true, 'word' => $newWord, 'total' => count($customWords)];
    }
    
    /**
     * Delete a custom word
     */
    public function deleteWord($word) {
        $word = trim($word);
        if (empty($word)) {
            return ['success' => false, 'error' => 'Word cannot be empty'];
        }
        
        $customWords = $this->loadCustomWords();
        $originalCount = count($customWords);
        
        $customWords = array_filter($customWords, function($w) use ($word) {
            return strtolower($w['word']) !== strtolower($word);
        });
        $customWords = array_values($customWords);
        
        if (count($customWords) === $originalCount) {
            return ['success' => false, 'error' => 'Word not found in custom words'];
        }
        
        $this->saveCustomWords($customWords);
        $this->clearCache();
        
        return ['success' => true, 'deleted' => $word, 'total' => count($customWords)];
    }
    
    /**
     * Delete multiple custom words (bulk delete)
     */
    public function deleteWords($words) {
        if (!is_array($words) || empty($words)) {
            return ['success' => false, 'error' => 'No words provided'];
        }
        
        $customWords = $this->loadCustomWords();
        $originalCount = count($customWords);
        $deletedWords = [];
        
        // Create lowercase lookup for words to delete
        $wordsToDelete = array_map('strtolower', array_map('trim', $words));
        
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
            return ['success' => false, 'error' => 'No matching words found in custom words'];
        }
        
        $this->saveCustomWords($customWords);
        $this->clearCache();
        
        return [
            'success' => true,
            'deleted' => $deletedWords,
            'deleted_count' => count($deletedWords),
            'total' => count($customWords)
        ];
    }
    
    /**
     * Get a specific custom word
     */
    public function getWord($word) {
        $word = trim($word);
        $customWords = $this->loadCustomWords();
        
        foreach ($customWords as $existing) {
            if (strtolower($existing['word']) === strtolower($word)) {
                return $existing;
            }
        }
        
        return null;
    }
    
    /**
     * Get all custom words
     */
    public function getAllCustomWords() {
        $customWords = $this->loadCustomWords();
        return array_column($customWords, 'word');
    }
    
    public function loadWords() {
        if ($this->words !== null) {
            return $this->words;
        }
        
        $cachedData = $this->loadFromCache();
        if ($cachedData !== false) {
            $this->words = $cachedData['words'];
            return $this->words;
        }
        
        $this->words = $this->loadFromFileOptimized();
        $this->saveToCache($this->words);
        
        return $this->words;
    }
    
    /**
     * Get all words including custom words
     */
    public function getAllWordsWithCustom() {
        if ($this->allWords !== null) {
            return $this->allWords;
        }
        
        $baseWords = $this->loadWords();
        $customWords = $this->getAllCustomWords();
        
        // Merge and sort
        $this->allWords = array_merge($baseWords, $customWords);
        sort($this->allWords, SORT_STRING | SORT_FLAG_CASE);
        
        return $this->allWords;
    }
    
    private function loadFromCache() {
        if (!file_exists($this->cacheFile)) {
            return false;
        }
        
        if (time() - filemtime($this->cacheFile) > $this->cacheDuration) {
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
    
    private function loadFromFileOptimized() {
        if (!file_exists($this->wordFile)) {
            throw new Exception("Word file not found: {$this->wordFile}");
        }
        
        $lines = file($this->wordFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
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
        
        return $words;
    }
    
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
    
    public function search($prefix = '', $suffix = '', $excludeList = [], $limit = MAX_SEARCH_RESULTS, $includeCustom = true) {
        $words = $includeCustom ? $this->getAllWordsWithCustom() : $this->loadWords();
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
    
    public function getCount() {
        return count($this->getAllWordsWithCustom());
    }
    
    public function getBaseCount() {
        return count($this->loadWords());
    }
    
    public function getCustomCount() {
        return count($this->loadCustomWords());
    }
    
    public function getRandom($count = 10, $excludeList = []) {
        $words = $this->getAllWordsWithCustom();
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
    
    public function clearCache() {
        if (file_exists($this->cacheFile)) {
            unlink($this->cacheFile);
        }
        $this->words = null;
        $this->allWords = null;
    }
}

/**
 * Session Manager for Exclusion List
 */
class ExclusionManager {
    private $sessionKey = 'excluded_words';
    
    public function __construct() {
        if (!isset($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = [];
        }
    }
    
    public function getExcluded() {
        return $_SESSION[$this->sessionKey] ?? [];
    }
    
    public function add($word) {
        $word = trim($word);
        if ($word !== '' && !in_array($word, $_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey][] = $word;
            return true;
        }
        return false;
    }
    
    public function addMultiple($words) {
        $added = 0;
        foreach ($words as $word) {
            if ($this->add($word)) {
                $added++;
            }
        }
        return $added;
    }
    
    public function remove($word) {
        $key = array_search($word, $_SESSION[$this->sessionKey]);
        if ($key !== false) {
            unset($_SESSION[$this->sessionKey][$key]);
            $_SESSION[$this->sessionKey] = array_values($_SESSION[$this->sessionKey]);
            return true;
        }
        return false;
    }
    
    public function isExcluded($word) {
        return in_array($word, $_SESSION[$this->sessionKey]);
    }
    
    public function clear() {
        $_SESSION[$this->sessionKey] = [];
        return true;
    }
    
    public function getCount() {
        return count($_SESSION[$this->sessionKey]);
    }
}
