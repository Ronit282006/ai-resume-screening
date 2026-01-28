<?php

echo "Testing Remotive API (Native PHP)...\n";

$url = 'https://remotive.com/api/remote-jobs?search=software&limit=5';

$options = [
    "http" => [
        "method" => "GET",
        "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36\r\n"
    ],
    "ssl" => [
        "verify_peer" => false,
        "verify_peer_name" => false,
    ],
];

$context = stream_context_create($options);

try {
    $response = file_get_contents($url, false, $context);
    
    if ($response === FALSE) {
        echo "Failed to fetch URL.\n";
        exit(1);
    }

    $data = json_decode($response, true);
    $count = count($data['jobs'] ?? []);
    
    echo "Success! Found $count jobs.\n";
    if ($count > 0) {
        echo "First Job: " . $data['jobs'][0]['title'] . "\n";
    }

} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
