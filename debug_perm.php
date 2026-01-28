<?php
$path = __DIR__ . '/bootstrap/cache';
echo "Path: " . $path . "\n";
echo "Exists: " . (is_dir($path) ? 'Yes' : 'No') . "\n";
echo "Writable: " . (is_writable($path) ? 'Yes' : 'No') . "\n";
file_put_contents($path . '/test.txt', 'test');
echo "File written.\n";
