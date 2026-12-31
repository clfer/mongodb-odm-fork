<?php

declare(strict_types=1);

/**
 * Stands in for the Voyage AI embeddings API on CI: a live account has a rate limit that all jobs share.
 *
 * Two texts are similar when they have words in common.
 */

$request    = json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR);
$dimensions = $request['output_dimension'] ?? 1024;
$data       = [];

foreach ((array) $request['input'] as $index => $text) {
    $words     = array_unique(str_word_count(strtolower($text), 1));
    $embedding = array_fill(0, $dimensions, 0.0);
    foreach ($words as $word) {
        $embedding[crc32($word) % $dimensions] = 1 / sqrt(count($words));
    }

    $data[] = ['object' => 'embedding', 'index' => $index, 'embedding' => base64_encode(pack('g*', ...$embedding))];
}

header('Content-Type: application/json');
echo json_encode(['object' => 'list', 'data' => $data, 'model' => $request['model'], 'usage' => ['total_tokens' => 1]], JSON_THROW_ON_ERROR);
