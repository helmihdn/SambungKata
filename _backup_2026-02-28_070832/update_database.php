<?php
/**
 * Update Database Files with New Word Data
 * Source: update_katabaru.txt
 * Targets: cache/words_index.json, database/indolist_schema_revised.sql
 */

$sourceFile = __DIR__ . '/update_katabaru.txt';
$jsonFile = __DIR__ . '/cache/words_index.json';
$sqlFile = __DIR__ . '/database/indolist_schema_revised.sql';

echo "=== DATABASE UPDATE SCRIPT ===\n";
echo "Source: update_katabaru.txt\n";
echo "Targets: words_index.json, indolist_schema_revised.sql\n\n";

// ================================================================
// 1. Read and Validate Source Data
// ================================================================
echo "1. Reading and validating source data...\n";
$sourceContent = file_get_contents($sourceFile);
$rawWords = array_filter(array_map('trim', preg_split('/[\r\n\s]+/', $sourceContent)));

$validWords = [];
$invalidWords = [];
$validationStats = [
    'total_raw' => count($rawWords),
    'empty' => 0,
    'non_ascii' => 0,
    'has_special_chars' => 0,
    'has_spaces' => 0
];

foreach ($rawWords as $word) {
    // Skip empty
    if (empty($word)) {
        $validationStats['empty']++;
        continue;
    }
    
    // Check for spaces
    if (strpos($word, ' ') !== false) {
        $validationStats['has_spaces']++;
        $invalidWords[] = ['word' => $word, 'reason' => 'Contains spaces'];
        continue;
    }
    
    // Check for hyphens, dots, or other punctuation
    if (preg_match('/[-.\'`,;:!?(){}\[\]]/', $word)) {
        $validationStats['has_special_chars']++;
        $invalidWords[] = ['word' => $word, 'reason' => 'Contains special characters'];
        continue;
    }
    
    // Check ASCII letters only (a-z, A-Z)
    if (!preg_match('/^[a-zA-Z]+$/', $word)) {
        $validationStats['non_ascii']++;
        $invalidWords[] = ['word' => $word, 'reason' => 'Contains non-ASCII characters'];
        continue;
    }
    
    // Valid word - normalize to lowercase
    $validWords[strtolower($word)] = true;
}

$validWords = array_keys($validWords);
sort($validWords);

echo "   Total raw entries: {$validationStats['total_raw']}\n";
echo "   Valid words: " . count($validWords) . "\n";
echo "   Invalid entries: " . count($invalidWords) . "\n";
if (count($invalidWords) > 0) {
    echo "   Invalid samples:\n";
    foreach (array_slice($invalidWords, 0, 5) as $inv) {
        echo "      - {$inv['word']}: {$inv['reason']}\n";
    }
}

// Remove duplicates within source
$sourceUnique = array_unique($validWords);
$duplicatesInSource = count($validWords) - count($sourceUnique);
$validWords = $sourceUnique;
echo "   Duplicates removed (within source): {$duplicatesInSource}\n\n";

// ================================================================
// 2. Read Existing Data from words_index.json
// ================================================================
echo "2. Loading existing data from words_index.json...\n";
$jsonContent = file_get_contents($jsonFile);
$existingData = json_decode($jsonContent, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die("ERROR: Invalid JSON in words_index.json - " . json_last_error_msg() . "\n");
}

$existingWords = $existingData['words'] ?? [];
echo "   Existing words: " . count($existingWords) . "\n\n";

// ================================================================
// 3. Merge Data (UPSERT Logic)
// ================================================================
echo "3. Merging data (UPSERT logic)...\n";

// Create lookup for existing words
$existingLookup = array_flip($existingWords);

// Track merge statistics
$mergeStats = [
    'new_words' => 0,
    'existing_words' => 0,
    'updated_words' => 0
];

// Start with existing words
$mergedWords = $existingWords;

// Add new words from source
foreach ($validWords as $word) {
    if (!isset($existingLookup[$word])) {
        // New word - add it
        $mergedWords[] = $word;
        $mergeStats['new_words']++;
    } else {
        // Exists - count as existing (word data is same in this simple case)
        $mergeStats['existing_words']++;
    }
}

// Remove duplicates and sort
$mergedWords = array_unique($mergedWords);
sort($mergedWords);

echo "   New words added: {$mergeStats['new_words']}\n";
echo "   Existing words found: {$mergeStats['existing_words']}\n";
echo "   Total merged words: " . count($mergedWords) . "\n\n";

// ================================================================
// 4. Update words_index.json
// ================================================================
echo "4. Updating words_index.json...\n";

$updatedJsonData = [
    'words' => $mergedWords,
    'metadata' => [
        'total_words' => count($mergedWords),
        'last_updated' => date('Y-m-d H:i:s'),
        'source' => 'Merged: words_index.json + update_katabaru.txt',
        'criteria' => 'ASCII letters only (a-z, A-Z), no duplicates, no multi-word phrases',
        'merge_info' => [
            'original_count' => count($existingWords),
            'source_file' => 'update_katabaru.txt',
            'source_valid_words' => count($validWords),
            'new_words_added' => $mergeStats['new_words'],
            'existing_words_found' => $mergeStats['existing_words'],
            'merge_date' => date('Y-m-d H:i:s')
        ]
    ]
];

$jsonOutput = json_encode($updatedJsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents($jsonFile, $jsonOutput);

$jsonSize = round(filesize($jsonFile) / 1024 / 1024, 2);
echo "   Written " . count($mergedWords) . " words\n";
echo "   File size: {$jsonSize} MB\n";
echo "   JSON validation: " . (json_decode(file_get_contents($jsonFile)) ? 'PASSED' : 'FAILED') . "\n\n";

// ================================================================
// 5. Generate indolist_schema_revised.sql
// ================================================================
echo "5. Generating indolist_schema_revised.sql...\n";

$totalWords = count($mergedWords);
$mergeDate = date('Y-m-d H:i:s');

$sqlHeader = <<<SQL
-- ================================================================
-- Railway.app MySQL Database Schema
-- Indonesian Word List (indolist_1.0.0) - REVISED (Updated)
-- ================================================================
-- Generated: {$totalWords} unique validated words
-- Source: Merged from words_index.json + update_katabaru.txt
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
  COMMENT='Indonesian word database for Sambung Kata game (updated dataset)';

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
    $endRecord = min(($batchIndex + 1) * $batchSize, $totalWords);
    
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

$sqlSize = round(filesize($sqlFile) / 1024 / 1024, 2);
echo "   Written " . count($mergedWords) . " words\n";
echo "   SQL batches: {$totalBatches}\n";
echo "   File size: {$sqlSize} MB\n\n";

// ================================================================
// 6. Consistency Verification
// ================================================================
echo "6. Consistency Verification...\n";

// Verify JSON
$verifyJson = json_decode(file_get_contents($jsonFile), true);
$jsonValid = (json_last_error() === JSON_ERROR_NONE);
$jsonWordCount = count($verifyJson['words'] ?? []);

// Verify SQL word count
$sqlContent = file_get_contents($sqlFile);
preg_match_all("/\('[a-zA-Z]+'\)/", $sqlContent, $sqlMatches);
$sqlWordCount = count($sqlMatches[0]);

// Check for invalid characters in final data
$invalidInFinal = [];
foreach ($mergedWords as $w) {
    if (!preg_match('/^[a-zA-Z]+$/', $w)) {
        $invalidInFinal[] = $w;
    }
}

// Check duplicates
$duplicates = count($mergedWords) - count(array_unique($mergedWords));

$countsMatch = ($jsonWordCount === $sqlWordCount) ? 'YES' : 'NO';
$noInvalidChars = (count($invalidInFinal) === 0) ? 'YES' : 'NO';
$noDuplicates = ($duplicates === 0) ? 'YES' : 'NO';

echo "   JSON valid: {$jsonValid}\n";
echo "   JSON word count: {$jsonWordCount}\n";
echo "   SQL word count: {$sqlWordCount}\n";
echo "   Counts match: {$countsMatch}\n";
echo "   No invalid characters: {$noInvalidChars}\n";
echo "   No duplicates: {$noDuplicates}\n";

// Verify source words are in final output
$missingSourceWords = [];
foreach ($validWords as $vw) {
    if (!in_array($vw, $mergedWords)) {
        $missingSourceWords[] = $vw;
    }
}
$allSourceIncluded = (count($missingSourceWords) === 0) ? 'YES' : 'NO';
echo "   All source words included: {$allSourceIncluded}\n\n";

// ================================================================
// Summary
// ================================================================
echo "=== UPDATE COMPLETE ===\n\n";
echo "Files Updated:\n";
echo "  1. {$jsonFile}\n";
echo "  2. {$sqlFile}\n\n";

echo "Statistics:\n";
echo "  - Original words: " . count($existingWords) . "\n";
echo "  - Source file entries: {$validationStats['total_raw']}\n";
echo "  - Valid source words: " . count($validWords) . "\n";
echo "  - New words added: {$mergeStats['new_words']}\n";
echo "  - Existing words found: {$mergeStats['existing_words']}\n";
echo "  - Total merged words: " . count($mergedWords) . "\n\n";

echo "Validation Results:\n";
echo "  - JSON structure: " . ($jsonValid ? 'PASSED' : 'FAILED') . "\n";
echo "  - Counts match: {$countsMatch}\n";
echo "  - No invalid chars: {$noInvalidChars}\n";
echo "  - No duplicates: {$noDuplicates}\n";
echo "  - Source words included: {$allSourceIncluded}\n\n";

echo "File Sizes:\n";
echo "  - words_index.json: {$jsonSize} MB\n";
echo "  - indolist_schema_revised.sql: {$sqlSize} MB\n\n";

echo "========================\n";
?>
