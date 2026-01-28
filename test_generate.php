<?php
require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$apiKey = $_ENV['GEMINI_API_KEY'];

$versions = ['v1beta', 'v1'];
$models = [
    'gemini-1.5-flash',
    'gemini-1.5-flash-latest',
    'gemini-pro',
    'gemini-1.0-pro' 
];

$data = [
    "contents" => [["parts" => [["text" => "Hi"]]]]
];

foreach ($versions as $version) {
    foreach ($models as $model) {
        $url = "https://generativelanguage.googleapis.com/$version/models/$model:generateContent?key=$apiKey";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        echo "Testing $version / $model ... Code: $httpCode\n";
        
        if ($httpCode == 200) {
            echo "SUCCESS!\n";
            exit;
        }
    }
}

echo "All Failed.\n";
