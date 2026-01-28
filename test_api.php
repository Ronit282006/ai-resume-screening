<?php
use Illuminate\Support\Facades\Http;

echo "Testing Remotive API...\n";

try {
    $role = 'software engineer';
    $url = 'https://remotive.com/api/remote-jobs';
    
    $response = Http::withOptions(['verify' => false])->timeout(10)->get($url, [
        'search' => $role,
        'limit' => 5
    ]);

    if ($response->successful()) {
        $data = $response->json();
        $count = count($data['jobs'] ?? []);
        echo "Success! Found $count jobs.\n";
        if ($count > 0) {
            echo "First Job: " . $data['jobs'][0]['title'] . "\n";
        } else {
            echo "Response: " . substr($response->body(), 0, 500) . "\n";
        }
    } else {
        echo "Failed. Status: " . $response->status() . "\n";
        echo "Body: " . $response->body() . "\n";
    }
} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
