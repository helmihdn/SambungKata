<?php
/**
 * Merge update_db.txt data into words_index.json and indolist_schema_revised.sql
 * Using UPSERT logic: new words are added, duplicates are handled
 */

$updateFile = __DIR__ . '/update_db.txt';
$jsonFile = __DIR__ . '/cache/words_index.json';
$sqlFile = __DIR__ . '/database/indolist_schema_revised.sql';

echo "=== DATABASE MERGE SCRIPT ===\n\n";

// ================================================================
// 1. Read existing data from words_index.json
// ================================================================
echo "1. Loading existing data from words_index.json...\n";
$jsonContent = file_get_contents($jsonFile);
$existingData = json_decode($jsonContent, true);
$existingWords = $existingData['words'] ?? [];
echo "   Existing words: " . count($existingWords) . "\n";

// ================================================================
// 2. Read new data from update_db.txt
// ================================================================
echo "\n2. Loading new data from update_db.txt...\n";
$updateContent = file_get_contents($updateFile);
$newWords = array_filter(array_map('trim', preg_split('/[\r\n\s]+/', $updateContent)));
$newWords = array_values($newWords);
echo "   New entries to merge: " . count($newWords) . "\n";
echo "   Sample: " . implode(', ', array_slice($newWords, 0, 10)) . "\n";

// ================================================================
// 3. Validate new words (ASCII letters only)
// ================================================================
echo "\n3. Validating new words...\n";
$validNewWords = [];
$invalidWords = [];
foreach ($newWords as $word) {
    if (empty($word)) continue;
    // Only ASCII letters a-z, A-Z
    if (preg_match('/^[a-zA-Z]+$/', $word)) {
        $validNewWords[] = strtolower($word);
    } else {
        $invalidWords[] = $word;
    }
}
$validNewWords = array_unique($validNewWords);
echo "   Valid words: " . count($validNewWords) . "\n";
if (count($invalidWords) > 0) {
    echo "   Invalid (skipped): " . count($invalidWords) . "\n";
    echo "   Samples: " . implode(', ', array_slice($invalidWords, 0, 5)) . "\n";
}

// ================================================================
// 4. Merge data (UPSERT logic)
// ================================================================
echo "\n4. Merging data (UPSERT)...\n";

// Create lookup for existing words
$existingLookup = array_flip($existingWords);

// Track statistics
$added = 0;
$replaced = 0;
$skipped = 0;

// Merge: add new words that don't exist
$mergedWords = $existingWords;
foreach ($validNewWords as $word) {
    if (!isset($existingLookup[$word])) {
        // New word - add it
        $mergedWords[] = $word;
        $added++;
    } else {
        // Exists - in this simple case, we keep existing (word is same)
        // For complex data with metadata, we would replace
        $replaced++;
    }
}

// Remove duplicates and sort
$mergedWords = array_unique($mergedWords);
sort($mergedWords);

echo "   Words added: {$added}\n";
echo "   Words already existed: {$replaced}\n";
echo "   Total merged words: " . count($mergedWords) . "\n";

// ================================================================
// 5. Update words_index.json
// ================================================================
echo "\n5. Updating words_index.json...\n";

$updatedJsonData = [
    'words' => $mergedWords,
    'metadata' => [
        'total_words' => count($mergedWords),
        'last_updated' => date('Y-m-d H:i:s'),
        'source' => 'Merged: words_index.json + update_db.txt',
        'criteria' => 'ASCII letters only (a-z, A-Z), no duplicates, no multi-word phrases',
        'merge_info' => [
            'original_count' => count($existingWords),
            'new_entries' => count($validNewWords),
            'added_count' => $added,
            'merge_date' => date('Y-m-d H:i:s')
        ]
    ]
];

$jsonOutput = json_encode($updatedJsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents($jsonFile, $jsonOutput);
echo "   Written " . count($mergedWords) . " words\n";
echo "   File size: " . round(filesize($jsonFile) / 1024 / 1024, 2) . " MB\n";

// ================================================================
// 6. Generate indolist_schema_revised.sql
// ================================================================
echo "\n6. Generating indolist_schema_revised.sql...\n";

$totalWords = count($mergedWords);
$mergeDate = date('Y-m-d H:i:s');

$sqlHeader = <<<SQL
-- ================================================================
-- Railway.app MySQL Database Schema
-- Indonesian Word List (indolist_1.0.0) - REVISED (Merged)
-- ================================================================
-- Generated: {$totalWords} unique validated words
-- Source: Merged from words_index.json + update_db.txt
-- Merge Date: {$mergeDate}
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
  COMMENT='Indonesian word database for Sambung Kata game (merged dataset)';

-- ================================================================
-- Data Import (INSERT IGNORE to prevent duplicate errors)
-- ================================================================
-- Import mode: Safe (ignores duplicates)
-- Batch size: 500 records per statement
-- Total unique words: {$totalWords}

SQL;

file_put_contents($sqlFile, $sqlHeader);

// Generate INSERT statements in batches of 500
$batchSize = 500;
$batches = array_chunk($mergedWords, $batchSize);
$totalBatches = count($batches);

foreach ($batches as $batchIndex => $batch) {
    $startRecord = ($batchIndex * $batchSize) + 1;
    $endRecord = min(($batchIndex + 1) * $batchSize, count($mergedWords));
    
    $sqlBatch = "\n-- Batch " . ($batchIndex + 1) . ": Records {$startRecord} to {$endRecord}\n";
    $sqlBatch .= "INSERT IGNORE INTO indolist_words (word) VALUES\n";
    
    $values = [];
    foreach ($batch as $word) {
        $escapedWord = str_replace("'", "''", $word);
        $values[] = "    ('{$escapedWord}')";
    }
    
    $sqlBatch .= implode(",\n", $values) . ";\n";
    file_put_contents($sqlFile, $sqlBatch, FILE_APPEND);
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

file_put_contents($sqlFile, $sqlFooter, FILE_APPEND);

echo "   Written " . count($mergedWords) . " words\n";
echo "   SQL batches: {$totalBatches}\n";
echo "   File size: " . round(filesize($sqlFile) / 1024 / 1024, 2) . " MB\n";

// ================================================================
// 7. Verification
// ================================================================
echo "\n7. Verification...\n";

// Verify JSON
$verifyJson = json_decode(file_get_contents($jsonFile), true);
$jsonValid = (json_last_error() === JSON_ERROR_NONE);
$jsonCount = count($verifyJson['words'] ?? []);

// Verify SQL word count
$sqlContent = file_get_contents($sqlFile);
preg_match_all("/\('[a-zA-Z]+'\)/", $sqlContent, $sqlMatches);
$sqlCount = count($sqlMatches[0]);

$match = ($jsonCount === $sqlCount) ? 'YES' : 'NO';
echo "   JSON valid: " . ($jsonValid ? 'YES' : 'NO') . "\n";
echo "   JSON word count: {$jsonCount}\n";
echo "   SQL word count: {$sqlCount}\n";
echo "   Counts match: {$match}\n";

// ================================================================
// Summary
// ================================================================
echo "\n=== MERGE COMPLETE ===\n";
echo "Files updated:\n";
echo "  1. {$jsonFile}\n";
echo "  2. {$sqlFile}\n";
echo "\nStatistics:\n";
echo "  - Original words: " . count($existingWords) . "\n";
echo "  - New entries from update_db.txt: " . count($validNewWords) . "\n";
echo "  - Words added: {$added}\n";
echo "  - Words already existed: {$replaced}\n";
echo "  - Total merged words: " . count($mergedWords) . "\n";
echo "======================\n";
?>
