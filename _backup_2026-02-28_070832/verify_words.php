<?php
/**
 * Verify specific words in the database
 */

$jsonFile = __DIR__ . '/cache/words_index.json';

echo "=== WORD VERIFICATION ===\n\n";

// Load database
$json = json_decode(file_get_contents($jsonFile), true);
$words = $json['words'];
$wordSet = array_flip($words); // For fast lookup

echo "Total words in database: " . count($words) . "\n\n";

// Words to verify
$wordsToCheck = [
    // Source words from update_katabaru.txt
    'katak', 'sambung', 'main', 'baru', 'test', 'demo', 'kata', 'lomba', 'game', 'seru',
    // Some edge cases
    'abadi', 'hello', 'world', 'indonesia',
    // Potential invalid patterns (should NOT exist)
    'test-word', 'hello123', 'café', 'naïve'
];

echo "Word Status:\n";
echo str_repeat('-', 50) . "\n";

foreach ($wordsToCheck as $w) {
    $found = isset($wordSet[$w]);
    $valid = preg_match('/^[a-zA-Z]+$/', $w);
    $status = $found ? '✓ FOUND' : '✗ NOT FOUND';
    $validity = $valid ? 'valid format' : 'INVALID format';
    
    echo sprintf("%-20s : %s (%s)\n", $w, $status, $validity);
}

echo "\n" . str_repeat('-', 50) . "\n";

// Show words by letter
echo "\nSample words by letter:\n";
$letters = range('a', 'z');
foreach ($letters as $letter) {
    $matching = array_filter($words, function($w) use ($letter) {
        return strtolower($w[0]) === $letter;
    });
    if (!empty($matching)) {
        $sample = array_slice(array_values($matching), 0, 3);
        echo "  {$letter}: " . implode(', ', $sample) . "...\n";
    }
}

// Statistics
echo "\n=== STATISTICS ===\n";
$wordLengths = array_map('strlen', $words);
echo "Shortest word: " . min($wordLengths) . " characters\n";
echo "Longest word: " . max($wordLengths) . " characters\n";
echo "Average length: " . round(array_sum($wordLengths) / count($wordLengths), 2) . " characters\n";

// Check for any invalid entries
$invalidEntries = array_filter($words, function($w) {
    return !preg_match('/^[a-zA-Z]+$/', $w);
});
echo "\nInvalid entries found: " . count($invalidEntries) . "\n";
if (count($invalidEntries) > 0) {
    echo "Samples: " . implode(', ', array_slice($invalidEntries, 0, 10)) . "\n";
}

echo "\n=== VERIFICATION COMPLETE ===\n";
?>
