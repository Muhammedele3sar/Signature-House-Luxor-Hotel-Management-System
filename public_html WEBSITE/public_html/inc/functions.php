<?php
// Bulletproof session initialization
if (!function_exists('safe_session_init')) {
    function safe_session_init(string $name = 'sh_public_booking'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionDir = __DIR__ . '/sessions';
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0777, true);
        }

        $sp = session_save_path();
        if ($sp === '' || !@is_dir($sp) || !@is_writable($sp)) {
            if (is_dir($sessionDir) && is_writable($sessionDir)) {
                @session_save_path($sessionDir);
            } else {
                @session_save_path(sys_get_temp_dir());
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            if (!empty($name)) {
                @session_name($name);
            }
            @session_start();
        }
    }
}

safe_session_init();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/i18n.php';

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function setting(string $key, string $default = ''): string
{
    static $settings = null;
    global $pdo;
    if ($settings === null) {
        $settings = [];
        $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings[$key] ?? $default;
}

function url(string $path = ''): string
{
    static $resolvedBase = null;
    if ($resolvedBase === null) {
        if (!empty($_SERVER['HTTP_HOST'])) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
                || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
            $scheme = $isHttps ? 'https' : 'http';
            $resolvedBase = $scheme . '://' . $_SERVER['HTTP_HOST'];
        } else {
            $resolvedBase = defined('APP_URL') ? APP_URL : 'https://signaturehouseluxor.com';
        }
    }
    return rtrim($resolvedBase, '/') . '/' . ltrim($path, '/');
}

function current_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(string $path): string
{
    return url('uploads/' . ltrim($path, '/'));
}

function is_active(string $path): string
{
    return trim(current_path(), '/') === trim($path, '/') ? 'active' : '';
}

function get_apartments(?int $limit = null): array
{
    global $pdo;
    $sql = "SELECT * FROM apartments WHERE status = 'active' ORDER BY sort_order ASC, id DESC";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    return $pdo->query($sql)->fetchAll();
}

function get_apartment_by_slug(string $slug): ?array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM apartments WHERE slug = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_apartment_images(int $apartmentId): array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM apartment_images WHERE apartment_id = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([$apartmentId]);
    return $stmt->fetchAll();
}

function get_apartment_services(int $apartmentId): array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT s.* FROM services s INNER JOIN apartment_services aps ON aps.service_id = s.id WHERE aps.apartment_id = ? AND s.status = 'active' ORDER BY s.sort_order ASC, s.id ASC");
    $stmt->execute([$apartmentId]);
    return $stmt->fetchAll();
}

function get_featured_services(int $limit = 8): array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM services WHERE status = 'active' AND is_featured = 1 ORDER BY sort_order ASC, id ASC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $services = $stmt->fetchAll();

    if (count($services) < $limit) {
        $ids = array_map(static fn($service) => (int) $service['id'], $services);
        $remaining = $limit - count($services);
        $sql = "SELECT * FROM services WHERE status = 'active'";
        if ($ids) {
            $sql .= " AND id NOT IN (" . implode(',', $ids) . ")";
        }
        $sql .= " ORDER BY sort_order ASC, id ASC LIMIT " . (int) $remaining;
        $services = array_merge($services, $pdo->query($sql)->fetchAll());
    }

    return $services;
}

function get_gallery(?int $limit = null): array
{
    global $pdo;
    $sql = "SELECT * FROM gallery WHERE status = 'active' ORDER BY sort_order ASC, id DESC";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    return $pdo->query($sql)->fetchAll();
}

function get_posts(?int $limit = null): array
{
    global $pdo;
    $sql = "SELECT * FROM blog_posts WHERE status = 'published' ORDER BY published_at DESC, id DESC";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    return $pdo->query($sql)->fetchAll();
}

function get_post_by_slug(string $slug): ?array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_faqs(): array
{
    global $pdo;
    return $pdo->query("SELECT * FROM faqs WHERE status = 'active' ORDER BY sort_order ASC, id ASC")->fetchAll();
}

function calculate_booking_total(array $apartment, string $checkIn, string $checkOut, int $adults, int $children, int $infants): float
{
    if ((int) $apartment['show_price'] !== 1) {
        return 0;
    }
    $in = DateTime::createFromFormat('Y-m-d', $checkIn);
    $out = DateTime::createFromFormat('Y-m-d', $checkOut);
    if (!$in || !$out || $out <= $in) {
        return 0;
    }
    $nights = (int) $in->diff($out)->days;
    $baseGuests = max(1, (int) $apartment['base_adults']);
    $extraAdults = max(0, $adults - $baseGuests);
    $nightPrice = (float) $apartment['price_per_night'];
    $guestExtra = ($extraAdults * (float) $apartment['extra_adult_price']) + ($children * (float) $apartment['child_price']) + ($infants * (float) $apartment['infant_price']);
    return ($nightPrice + $guestExtra) * $nights;
}

function render_turnstile(string $formKey): string
{
    $enabledKey = 'turnstile_' . $formKey . '_enabled';
    if (setting($enabledKey, '0') !== '1') {
        return '';
    }
    $siteKey = setting('turnstile_site_key');
    if ($siteKey === '') {
        return '';
    }
    return '<div class="cf-turnstile" data-language="en" data-sitekey="' . h($siteKey) . '"></div>';
}

function verify_turnstile(string $formKey): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (str_starts_with($host, '127.0.0.1') || str_starts_with($host, 'localhost') || str_starts_with($host, '[::1]')) {
        return true;
    }

    $enabledKey = 'turnstile_' . $formKey . '_enabled';
    if (setting($enabledKey, '0') !== '1') {
        return true;
    }
    $secret = setting('turnstile_secret_key');
    $token = $_POST['cf-turnstile-response'] ?? '';
    if ($secret === '' || $token === '') {
        return false;
    }
    $payload = http_build_query([
        'secret' => $secret,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $payload,
            'timeout' => 10,
        ],
    ]);
    $result = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);
    if (!$result) {
        return false;
    }
    $json = json_decode($result, true);
    return !empty($json['success']);
}

function page_meta(array $data = []): array
{
    return [
        'title' => $data['seo_title'] ?? setting('site_seo_title', setting('site_name', 'Signature House Luxor')),
        'description' => $data['seo_description'] ?? setting('site_seo_description', ''),
        'keywords' => $data['seo_keywords'] ?? setting('site_seo_keywords', ''),
    ];
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// Enforce the public maintenance gate before any page-specific logic runs.
require_once __DIR__ . '/maintenance.php';
maintenance_check_access();
