<?php
// Local development router for PHP built-in web server (emulating Apache .htaccess)
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$file = __DIR__ . $uri;

// 1. If it's a physical file or directory that exists, serve as-is
if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    return false; // Built-in server serves static file directly
}

$trimmed = trim($uri, '/');

// 2. Homepage
if ($trimmed === '' || $trimmed === 'index.php') {
    require __DIR__ . '/index.php';
    return;
}

// 3. Apartments
if ($trimmed === 'apartment' || $trimmed === 'apartments') {
    require __DIR__ . '/apartments.php';
    return;
}

if (preg_match('#^apartment/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/apartment-details.php';
    return;
}

// 4. Blog
if ($trimmed === 'blog') {
    require __DIR__ . '/blog.php';
    return;
}

if (preg_match('#^blog/([a-zA-Z0-9-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/blog-details.php';
    return;
}

// 5. Contact, Gallery, FAQ, Booking
if ($trimmed === 'contact-us' || $trimmed === 'contact') {
    require __DIR__ . '/contact.php';
    return;
}

if ($trimmed === 'gallery') {
    require __DIR__ . '/gallery.php';
    return;
}

if ($trimmed === 'faq') {
    require __DIR__ . '/faq.php';
    return;
}

if ($trimmed === 'booking') {
    require __DIR__ . '/booking.php';
    return;
}

// 6. Direct script match if exists
if (file_exists(__DIR__ . '/' . $trimmed . '.php')) {
    require __DIR__ . '/' . $trimmed . '.php';
    return;
}

// 7. Not found
if (file_exists(__DIR__ . '/not-found.php')) {
    http_response_code(404);
    require __DIR__ . '/not-found.php';
    return;
}

require __DIR__ . '/index.php';
