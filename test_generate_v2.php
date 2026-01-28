<?php
require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$apiKey = trim(str_replace(['"', "'"], '', $_ENV['GEMINI_API_KEY']));

$configs = [
    ['v1', 'gemini-pro'],
    ['v1beta', 'gemini-pro'],
    ['v1beta', 'gemini-1.0-pro'],
    ['v1beta', 'gemini-1.5-flash-8b'],
    ['v1beta', 'gemini-1.5-pro'],
];

$data = [
    "contents" => [["parts" => [["text" => "Hi"]]]]
];

foreach ($configs as $conf) {
    list($version, $model) = $conf;
    
    // Try both with and without models/ prefix in URL just in case, though doc says yes
    $urls = [
        "https://generativelanguage.googleapis.com/$version/models/$model:generateContent?key=$apiKey",
    ];

    foreach ($urls as $url) {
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
            echo "SUCCESS with $model on $version!\n";
            // Print response to be sure
            echo substr($response, 0, 100) . "...\n";
            file_put_contents('working_config.txt', "$version|$model");
            exit;
        }
    }
}

echo "All Failed.\n";
