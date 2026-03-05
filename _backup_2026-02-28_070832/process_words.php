<?php
// Read indolist_1.0.0.txt
$txt_content = file_get_contents(__DIR__ . '/indolist_1.0.0.txt');

// Read words_index.json
$json_content = file_get_contents(__DIR__ . '/cache/words_index.json');
$json_data = json_decode($json_content, true);

// Combine all words from both sources
$all_words = [];

// From txt file - each line is a word
$txt_lines = preg_split('/\r\n|\r|\n/', $txt_content);
foreach ($txt_lines as $line) {
    $line = trim($line);
    if (!empty($line)) {
        $all_words[] = $line;
    }
}

// From JSON
if (isset($json_data['words'])) {
    $all_words = array_merge($all_words, $json_data['words']);
}

echo "Total entries from both sources: " . count($all_words) . PHP_EOL;

// Process and filter words
$valid_words = [];
$multi_word_bases = [];

// First pass: identify base words from multi-word phrases
// A multi-word phrase contains spaces or hyphens
foreach ($all_words as $word) {
    $word = trim($word);
    if (empty($word)) continue;
    
    // Check if it's a multi-word phrase (contains space or is clearly a phrase)
    if (strpos($word, ' ') !== false) {
        // This is a multi-word phrase - extract the first word as base
        $parts = preg_split('/\s+/', $word);
        $first_word = strtolower(trim($parts[0]));
        if (!empty($first_word) && preg_match('/^[a-zA-Z]+$/', $first_word)) {
            $multi_word_bases[$first_word] = true;
        }
    } elseif (strpos($word, '-') !== false && strpos($word, '-') === 0) {
        // Suffix like -an, -i, etc. - skip
        continue;
    } elseif (strpos($word, '-') !== false) {
        // Hyphenated word like "aba-aba" - extract parts
        $parts = explode('-', $word);
        foreach ($parts as $part) {
            $part = trim(strtolower($part));
            if (!empty($part) && preg_match('/^[a-zA-Z]+$/', $part)) {
                $multi_word_bases[$part] = true;
            }
        }
    }
}

echo "Multi-word base words to exclude: " . count($multi_word_bases) . PHP_EOL;

// Second pass: validate each word
foreach ($all_words as $word) {
    $word = trim($word);
    if (empty($word)) continue;
    
    $lower_word = strtolower($word);
    
    // Rule 1: Only ASCII letters a-z, A-Z (no numbers, no special chars, no diacritics)
    // Using D modifier for strict matching
    if (!preg_match('/^[a-zA-Z]+$/', $word)) {
        continue;
    }
    
    // Rule 2: No special characters, numbers, punctuation (already covered by regex above)
    // This rejects: é, ñ, ā, 123, @, #, etc.
    
    // Rule 3: Single token - no spaces, hyphens, dots, slashes
    if (strpos($word, ' ') !== false || 
        strpos($word, '-') !== false || 
        strpos($word, '.') !== false || 
        strpos($word, '/') !== false ||
        strpos($word, '(') !== false ||
        strpos($word, ')') !== false ||
        strpos($word, ',') !== false) {
        continue;
    }
    
    // Rule 4: No abbreviations with periods (already covered above)
    
    // Rule 5: Exclude if it appears as part of a multi-word phrase
    if (isset($multi_word_bases[$lower_word])) {
        continue;
    }
    
    // Add to valid words (deduplicated via associative array)
    $valid_words[$lower_word] = true;
}

// Get unique valid words
$final_words = array_keys($valid_words);
sort($final_words);

// Output to file
$output = implode("\n", $final_words);
file_put_contents(__DIR__ . '/valid_words.txt', $output);

echo "Valid unique words: " . count($final_words) . PHP_EOL;
echo "Output saved to valid_words.txt" . PHP_EOL;

// Show first 100 words as sample
echo "\nFirst 100 words:\n";
echo implode(' ', array_slice($final_words, 0, 100)) . "\n";
?>
