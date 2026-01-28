<?php
require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$apiKey = $_ENV['GEMINI_API_KEY'];

echo "Key Length: " . strlen($apiKey) . "\n";
echo "Key First 3: " . substr($apiKey, 0, 3) . "\n";
echo "Key Last 3: " . substr($apiKey, -3) . "\n";
echo "Contains space? " . (strpos($apiKey, ' ') !== false ? 'YES' : 'NO') . "\n";

$cleanKey = trim(str_replace(['"', "'"], '', $apiKey));

echo "Clean Key Length: " . strlen($cleanKey) . "\n";

$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=$cleanKey";

$data = [
    "contents" => [["parts" => [["text" => "Hello"]]]]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Response Code: $httpCode\n";
echo "Response: $response\n";
