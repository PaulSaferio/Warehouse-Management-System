<?php
echo "<h1>Path Debug Information</h1>";

// Current directory
echo "<p><strong>Current Directory:</strong> " . __DIR__ . "</p>";

// Document root
echo "<p><strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";

// Request URI
echo "<p><strong>Request URI:</strong> " . $_SERVER['REQUEST_URI'] . "</p>";

// Check if CSS files exist
$css_files = [
    'style.css' => 'css/style.css',
    'components.css' => 'css/components.css',
    '../css/style.css' => '../css/style.css',
    '../css/components.css' => '../css/components.css',
    '/stockpro_wms/css/style.css' => '/stockpro_wms/css/style.css',
    '/stockpro_wms/css/components.css' => '/stockpro_wms/css/components.css',
];

echo "<h2>CSS File Check:</h2>";
foreach ($css_files as $label => $file) {
    $full_path = $_SERVER['DOCUMENT_ROOT'] . $file;
    $exists = file_exists($full_path) ? "✅ EXISTS" : "❌ MISSING";
    echo "<p><strong>$label:</strong> $exists - $full_path</p>";
}

// Test URL access
echo "<h2>Test URLs:</h2>";
$base_url = "http://" . $_SERVER['HTTP_HOST'];
$test_urls = [
    'CSS Style' => $base_url . '/stockpro_wms/css/style.css',
    'CSS Components' => $base_url . '/stockpro_wms/css/components.css',
];

foreach ($test_urls as $name => $url) {
    echo "<p><strong>$name:</strong> <a href='$url' target='_blank'>$url</a></p>";
}
?>