<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Repositories\SettingsRepository;
use App\Core\View;

echo "--- 1. Testing SettingsRepository ---\n";
$settings = SettingsRepository::all();
echo "store_location: " . ($settings['store_location'] ?? 'NOT SET') . "\n";
echo "store_address: " . ($settings['store_address'] ?? 'NOT SET') . "\n";
echo "store_map_zoom: " . ($settings['store_map_zoom'] ?? 'NOT SET') . "\n";

echo "\n--- 2. Testing Store Location Partial Rendering ---\n";
ob_start();
require __DIR__ . '/../views/partials/store-location.php';
$html = ob_get_clean();

// Check for exact target URL
$targetUrl = 'https://maps.google.com/maps?q=Bhalwal%2C%20Sargodha%2C%20Pakistan&z=14&output=embed';
if (str_contains($html, $targetUrl) || str_contains($html, ea($targetUrl))) {
    echo "PASS: Exact Google Maps embed URL found in iframe src!\n";
} else {
    echo "FAIL: Expected embed URL not found in output.\n";
    // Search for src attribute
    preg_match('/<iframe[^>]+src="([^"]+)"/', $html, $m);
    echo "Actual iframe src: " . ($m[1] ?? 'NOT FOUND') . "\n";
}

// Check for Fallback Elements
if (str_contains($html, 'store-location-iframe-fallback') &&
    str_contains($html, 'store-location-fallback-actions') &&
    str_contains($html, 'store-location-map-footer-links')) {
    echo "PASS: Fallback elements and links successfully rendered!\n";
} else {
    echo "FAIL: Fallback elements missing!\n";
}

// Check for Directions and View links
if (str_contains($html, 'https://www.google.com/maps/dir/?api=1&destination=Bhalwal%2C%20Sargodha%2C%20Pakistan') &&
    str_contains($html, 'https://www.google.com/maps/search/?api=1&query=Bhalwal%2C%20Sargodha%2C%20Pakistan')) {
    echo "PASS: Valid Google Maps directions and search action links found!\n";
} else {
    echo "FAIL: Directions or search links not found or malformed!\n";
}

// Check that no restrictive sandbox attribute is present
if (preg_match('/<iframe[^>]+sandbox/i', $html)) {
    echo "FAIL: Iframe contains restrictive sandbox attribute!\n";
} else {
    echo "PASS: No restrictive iframe sandbox attribute present!\n";
}

echo "\n--- 3. Testing Home Page Rendering with Location Section ---\n";
try {
    $homeHtml = View::render('pages/home', [
        'title' => 'Home',
        'featuredProducts' => [],
        'categories' => [],
        'cartCount' => 0,
        'announcement' => $settings['announcement'] ?? '',
    ]);
    if (str_contains($homeHtml, 'id="our-location"')) {
        echo "PASS: Home page renders store location section cleanly!\n";
    } else {
        echo "FAIL: Store location section not found in Home page!\n";
    }
} catch (Throwable $e) {
    echo "ERROR rendering home page: " . $e->getMessage() . "\n";
}

echo "\n--- 4. Testing Contact Page Rendering with Location Section ---\n";
try {
    $contactHtml = View::render('pages/static', [
        'slug' => 'contact',
        'title' => 'Contact Us',
        'page' => [
            'title' => 'Contact Us',
            'updated_at' => '2026-11-29',
            'content' => [
                'Customer Concierge' => 'Reach our team...',
            ],
        ],
        'cartCount' => 0,
        'announcement' => $settings['announcement'] ?? '',
    ]);
    if (str_contains($contactHtml, 'id="our-location"')) {
        echo "PASS: Contact page renders store location section cleanly!\n";
    } else {
        echo "FAIL: Store location section not found in Contact page!\n";
    }
} catch (Throwable $e) {
    echo "ERROR rendering contact page: " . $e->getMessage() . "\n";
}

echo "\nAll automated location checks complete!\n";
