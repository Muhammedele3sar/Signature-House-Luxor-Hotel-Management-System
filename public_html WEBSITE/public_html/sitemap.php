<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/db.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$baseUrl = rtrim(APP_URL, '/') . '/';
$items = [];

$staticPages = [
    '' => 'index.php',
    'apartment/' => 'apartments.php',
    'gallery/' => 'gallery.php',
    'blog/' => 'blog.php',
    'faq/' => 'faq.php',
    'contact-us/' => 'contact.php',
    'booking/' => 'booking.php',
];

foreach ($staticPages as $path => $file) {
    if (!is_file(__DIR__ . '/' . $file)) {
        continue;
    }

    $items[] = [
        'url' => $baseUrl . $path,
        'lastmod' => gmdate('Y-m-d', (int) filemtime(__DIR__ . '/' . $file)),
    ];
}

try {
    $apartments = $pdo->query(
        "SELECT slug, updated_at, created_at
         FROM apartments WHERE status = 'active' ORDER BY id ASC"
    )->fetchAll();

    foreach ($apartments as $apartment) {
        $items[] = [
            'url' => $baseUrl . 'apartment/' . rawurlencode($apartment['slug']) . '/',
            'lastmod' => substr((string) ($apartment['updated_at'] ?: $apartment['created_at']), 0, 10),
        ];
    }

    $posts = $pdo->query(
        "SELECT slug, published_at, created_at
         FROM blog_posts WHERE status = 'published' ORDER BY id ASC"
    )->fetchAll();

    foreach ($posts as $post) {
        $items[] = [
            'url' => $baseUrl . 'blog/' . rawurlencode($post['slug']) . '/',
            'lastmod' => substr((string) ($post['published_at'] ?: $post['created_at']), 0, 10),
        ];
    }
} catch (Throwable $exception) {
    error_log('Sitemap generation failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Sitemap temporarily unavailable.');
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($items as $item) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($item['url'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $item['lastmod'])) {
        echo '    <lastmod>' . $item['lastmod'] . "</lastmod>\n";
    }

    echo "  </url>\n";
}

echo '</urlset>';
