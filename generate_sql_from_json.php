<?php
/**
 * Generate indolist_schema_revised.sql from cache/words_index.json
 */

$jsonFile = __DIR__ . '/cache/words_index.json';
$sqlOutputFile = __DIR__ . '/database/indolist_schema_revised.sql';

// Load JSON data
$jsonData = file_get_contents($jsonFile);
$data = json_decode($jsonData, true);

if (!isset($data['words']) || !is_array($data['words'])) {
    die("Error: Invalid JSON structure. Expected 'words' array.\n");
}

$words = $data['words'];
$totalWords = count($words);

echo "Loaded {$totalWords} words from {$jsonFile}\n";

// Generate SQL file
$sqlContent = "-- ================================================================
-- Railway.app MySQL Database Schema
-- Indonesian Word List (indolist_1.0.0) - REVISED (Updated with New Words)
-- ================================================================
-- Generated: {$totalWords} unique validated words
-- Source: cache/words_index.json
-- Generated Date: " . date('Y-m-d H:i:s') . "
-- Criteria: ASCII letters only (a-z, A-Z), no duplicates, no multi-word phrases
-- Compatible: MySQL 8.0+
-- Engine: InnoDB with utf8mb4_unicode_ci
-- ================================================================

-- ================================================================
-- PRE-IMPORT: Clear existing data safely
-- ================================================================
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE indolist_words;
SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================
-- Reset and configure session
-- ================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET autocommit = 0;
SET unique_checks = 0;

-- ================================================================
-- Drop and recreate table for clean installation
-- ================================================================
DROP TABLE IF EXISTS indolist_words;

-- ================================================================
-- Optimized Table Structure
-- ================================================================
CREATE TABLE indolist_words (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Unique identifier',
    word VARCHAR(255) NOT NULL COMMENT 'Indonesian word (ASCII letters only)',
    word_length TINYINT UNSIGNED GENERATED ALWAYS AS (CHAR_LENGTH(word)) STORED COMMENT 'Computed word length (1-255)',
    first_letter CHAR(1) GENERATED ALWAYS AS (LOWER(LEFT(word, 1))) STORED COMMENT 'First letter (lowercase) for indexing',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',

    -- Optimized indexes for search performance
    UNIQUE KEY uk_word (word),
    KEY idx_word_full (word),
    KEY idx_word_length (word_length),
    KEY idx_first_letter (first_letter),
    KEY idx_prefix_3 (word(3)),
    KEY idx_prefix_5 (word(5)),

    -- Composite index for common query patterns
    KEY idx_letter_length (first_letter, word_length)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Indonesian word database for Sambung Kata game (updated dataset)';

-- ================================================================
-- Data Import (INSERT IGNORE to prevent duplicate errors)
-- ================================================================
-- Import mode: Safe (ignores duplicates)
-- Batch size: 500 records per statement
-- Total unique words: {$totalWords}

";

$batchSize = 500;
$batchCount = 0;
$currentBatch = [];

foreach ($words as $index => $word) {
    $currentBatch[] = "('" . addslashes($word) . "')";
    
    // Write batch when full or at end
    if (count($currentBatch) >= $batchSize || $index === $totalWords - 1) {
        $batchCount++;
        $startRecord = ($batchCount - 1) * $batchSize + 1;
        $endRecord = min($batchCount * $batchSize, $totalWords);
        
        $sqlContent .= "-- Batch {$batchCount}: Records {$startRecord} to {$endRecord}\n";
        $sqlContent .= "INSERT IGNORE INTO indolist_words (word) VALUES\n";
        $sqlContent .= "    " . implode(",\n    ", $currentBatch) . ";\n\n";
        
        $currentBatch = [];
    }
}

// Write to file
file_put_contents($sqlOutputFile, $sqlContent);

echo "Successfully generated {$sqlOutputFile} with {$totalWords} words in {$batchCount} batches.\n";
echo "File size: " . number_format(filesize($sqlOutputFile)) . " bytes\n";
