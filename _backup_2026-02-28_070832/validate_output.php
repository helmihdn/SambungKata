<?php
// Validate the updated JSON file
$jsonFile = __DIR__ . '/cache/words_index.json';
$sqlFile = __DIR__ . '/database/indolist_schema_revised.sql';

echo "=== VALIDATION REPORT ===\n\n";

// 1. Validate JSON
echo "1. JSON File Validation:\n";
$jsonContent = file_get_contents($jsonFile);
$data = json_decode($jsonContent, true);

if (json_last_error() === JSON_ERROR_NONE) {
    echo "   Status: VALID JSON\n";
    echo "   Total words: " . count($data['words']) . "\n";
    echo "   Has metadata: " . (isset($data['metadata']) ? 'YES' : 'NO') . "\n";
    
    // Check for invalid words
    $invalid = [];
    foreach ($data['words'] as $w) {
        if (!preg_match('/^[a-zA-Z]+$/', $w)) {
            $invalid[] = $w;
        }
    }
    echo "   Invalid words (non-ASCII): " . count($invalid) . "\n";
    if (count($invalid) > 0) {
        echo "   Samples: " . implode(', ', array_slice($invalid, 0, 5)) . "\n";
    }
    
    // Check for duplicates
    $unique = array_unique($data['words']);
    echo "   Duplicates found: " . (count($data['words']) - count($unique)) . "\n";
} else {
    echo "   Status: INVALID - " . json_last_error_msg() . "\n";
}

echo "\n2. SQL File Validation:\n";
$sqlContent = file_get_contents($sqlFile);

// Count INSERT statements
preg_match_all("/INSERT IGNORE INTO/", $sqlContent, $matches);
echo "   INSERT batches: " . count($matches[0]) . "\n";

// Count VALUES
preg_match_all("/\('[a-zA-Z]+'\)/", $sqlContent, $values);
echo "   Word entries: " . count($values[0]) . "\n";

// Check file structure
echo "   Has CREATE TABLE: " . (strpos($sqlContent, 'CREATE TABLE indolist_words') !== false ? 'YES' : 'NO') . "\n";
echo "   Has TRUNCATE: " . (strpos($sqlContent, 'TRUNCATE TABLE') !== false ? 'YES' : 'NO') . "\n";

echo "\n3. File Sizes:\n";
echo "   JSON: " . round(filesize($jsonFile) / 1024 / 1024, 2) . " MB\n";
echo "   SQL: " . round(filesize($sqlFile) / 1024 / 1024, 2) . " MB\n";

echo "\n4. Sample Data:\n";
echo "   First 5 words: " . implode(', ', array_slice($data['words'], 0, 5)) . "\n";
echo "   Last 5 words: " . implode(', ', array_slice($data['words'], -5)) . "\n";

echo "\n=== VALIDATION COMPLETE ===\n";
?>
