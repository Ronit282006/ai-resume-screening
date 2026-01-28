<?php
require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$apiKey = $_ENV['GEMINI_API_KEY'];
$url = "https://generativelanguage.googleapis.com/v1beta/models?key=$apiKey";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

$response = curl_exec($ch);
$data = json_decode($response, true);

if (isset($data['error'])) {
    echo "ERROR CODE: " . $data['error']['code'] . "\n";
    echo "ERROR MESSAGE: " . $data['error']['message'] . "\n";
} else {
    echo "AVAILABLE MODELS:\n";
    if (isset($data['models'])) {
        foreach ($data['models'] as $model) {
            echo "- " . $model['name'] . "\n";
        }
    } else {
        echo "No models found or info missing.\n";
        print_r($data);
    }
}
