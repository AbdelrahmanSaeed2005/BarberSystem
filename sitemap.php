<?php
define('CSP_PROFILE', 'public');
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

$urls = [
    ['loc' => BASE_URL . '/', 'changefreq' => 'weekly', 'priority' => '1.0'],
    ['loc' => BASE_URL . '/login.php', 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => BASE_URL . '/register.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
    echo '<changefreq>' . htmlspecialchars($u['changefreq']) . '</changefreq>';
    echo '<priority>' . htmlspecialchars($u['priority']) . '</priority></url>' . "\n";
}
echo '</urlset>';
