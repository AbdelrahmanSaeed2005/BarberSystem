<?php
define('CSP_PROFILE', 'public');
require_once __DIR__ . '/config/config.php';

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: public, max-age=86400');

$sm = BASE_URL . '/sitemap.xml';

echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /barber/\n";
echo "Disallow: /includes/\n";
echo "Disallow: /config/\n";
echo "Disallow: /cache/\n";
echo "Disallow: /logs/\n";
echo "Disallow: /vendor/\n";
echo "\n";
echo 'Sitemap: ' . $sm . "\n";
