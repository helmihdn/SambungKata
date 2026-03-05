<?php
$json = json_decode(file_get_contents(__DIR__ . '/cache/words_index.json'), true);
$words = $json['words'];

// Check for the new words
$newWords = ['katak', 'sambung', 'main', 'baru', 'test', 'demo', 'kata', 'lomba', 'game', 'seru'];
echo "New words status:\n";
foreach ($newWords as $w) {
    $found = in_array($w, $words);
    echo "  {$w}: " . ($found ? 'FOUND' : 'NOT FOUND') . "\n";
}

// Show words around 'katak' alphabetically
$idx = array_search('katak', $words);
if ($idx !== false) {
    echo "\nContext around katak:\n";
    echo implode(', ', array_slice($words, max(0, $idx-2), 5)) . "\n";
}

echo "\nTotal words: " . count($words) . "\n";
echo "First 5: " . implode(', ', array_slice($words, 0, 5)) . "\n";
echo "Last 5: " . implode(', ', array_slice($words, -5)) . "\n";
?>
