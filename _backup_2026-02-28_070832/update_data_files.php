<?php
/**
 * Update words_index.json and indolist_schema_revised.sql
 * with validated words from valid_words_clean.txt
 */

$validWordsFile = __DIR__ . '/valid_words_clean.txt';
$jsonOutputFile = __DIR__ . '/cache/words_index.json';
$sqlOutputFile = __DIR__ . '/database/indolist_schema_revised.sql';

// Read validated words
$words = file($validWordsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

// Deduplicate and sort
$words = array_unique($words);
sort($words);

$totalWords = count($words);
echo "Total validated words: {$totalWords}\n\n";

// ================================================================
// 1. Update words_index.json
// ================================================================
echo "Updating words_index.json...\n";

$jsonData = [
    'words' => $words,
    'metadata' => [
        'total_words' => $totalWords,
        'last_updated' => date('Y-m-d H:i:s'),
        'source' => 'valid_words_clean.txt',
        'criteria' => 'ASCII letters only (a-z, A-Z), no duplicates, no multi-word phrases, no abbreviations'
    ]
];

$jsonContent = json_encode($jsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents($jsonOutputFile, $jsonContent);

echo "  - Written {$totalWords} words to words_index.json\n";
echo "  - File size: " . round(filesize($jsonOutputFile) / 1024 / 1024, 2) . " MB\n\n";

// ================================================================
// 2. Generate indolist_schema_revised.sql
// ================================================================
echo "Generating indolist_schema_revised.sql...\n";

$sqlHeader = <<<SQL
-- ================================================================
-- Railway.app MySQL Database Schema
-- Indonesian Word List (indolist_1.0.0) - REVISED (Cleaned)
-- ================================================================
-- Generated: {$totalWords} unique validated words
-- Source: valid_words_clean.txt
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
  COMMENT='Indonesian word database for Sambung Kata game (cleaned dataset)';

-- ================================================================
-- Data Import (INSERT IGNORE to prevent duplicate errors)
-- ================================================================
-- Import mode: Safe (ignores duplicates)
-- Batch size: 500 records per statement
-- Total unique words: {$totalWords}

SQL;

file_put_contents($sqlOutputFile, $sqlHeader);

// Generate INSERT statements in batches of 500
$batchSize = 500;
$batches = array_chunk($words, $batchSize);
$totalBatches = count($batches);

foreach ($batches as $batchIndex => $batch) {
    $startRecord = ($batchIndex * $batchSize) + 1;
    $endRecord = min(($batchIndex + 1) * $batchSize, $totalWords);
    
    $sqlBatch = "\n-- Batch " . ($batchIndex + 1) . ": Records {$startRecord} to {$endRecord}\n";
    $sqlBatch .= "INSERT IGNORE INTO indolist_words (word) VALUES\n";
    
    $values = [];
    foreach ($batch as $word) {
        // Escape single quotes in word (shouldn't be any, but be safe)
        $escapedWord = str_replace("'", "''", $word);
        $values[] = "    ('{$escapedWord}')";
    }
    
    $sqlBatch .= implode(",\n", $values) . ";\n";
    
    file_put_contents($sqlOutputFile, $sqlBatch, FILE_APPEND);
    
    if (($batchIndex + 1) % 10 === 0 || $batchIndex === $totalBatches - 1) {
        echo "  - Written batch " . ($batchIndex + 1) . " of {$totalBatches} (records {$startRecord}-{$endRecord})\n";
    }
}

// Add footer
$sqlFooter = <<<SQL

-- ================================================================
-- POST-IMPORT: Restore settings and optimize
-- ================================================================
SET autocommit = 1;
SET unique_checks = 1;
SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================
-- Verify import
-- ================================================================
-- SELECT COUNT(*) as total_words FROM indolist_words;
-- Expected: {$totalWords} rows

-- ================================================================
-- END OF SCHEMA
-- ================================================================
SQL;

file_put_contents($sqlOutputFile, $sqlFooter, FILE_APPEND);

$sqlFileSize = round(filesize($sqlOutputFile) / 1024 / 1024, 2);
echo "\n  - SQL file size: {$sqlFileSize} MB\n";
echo "  - Total batches: {$totalBatches}\n\n";

// ================================================================
// Summary
// ================================================================
echo "===============================================================\n";
echo "UPDATE COMPLETE\n";
echo "===============================================================\n";
echo "Files updated:\n";
echo "  1. {$jsonOutputFile}\n";
echo "  2. {$sqlOutputFile}\n";
echo "\nStatistics:\n";
echo "  - Total validated words: {$totalWords}\n";
echo "  - JSON file size: " . round(filesize($jsonOutputFile) / 1024 / 1024, 2) . " MB\n";
echo "  - SQL file size: {$sqlFileSize} MB\n";
echo "  - SQL batches: {$totalBatches} ({$batchSize} records per batch)\n";
echo "===============================================================\n";
?>
