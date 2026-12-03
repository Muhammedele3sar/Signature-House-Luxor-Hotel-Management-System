<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

require_once __DIR__ . '/../../inc/functions.php';

// ── 1. Authenticate Request via Server-to-Server API Key ─────────────────────
$headers = getallheaders();
$apiKey = $headers['X-PMS-API-KEY'] ?? $headers['x-pms-api-key'] ?? $_SERVER['HTTP_X_PMS_API_KEY'] ?? '';

// Configurable secure API secret (Fallback for local dev)
$expectedKey = getenv('PMS_WEBSITE_API_KEY') ?: 'shl_sec_7f9b2a14e6c805d2184ad903';

if (!hash_equals($expectedKey, (string) $apiKey)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Unauthorized. Valid X-PMS-API-KEY header required.',
        'timestamp' => date('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ── 2. Route Request ─────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$action = $_GET['action'] ?? '';

// Extract sub-route if provided
$subroute = trim(str_replace('/api/v1', '', $uri), '/');
if ($subroute && !$action) {
    $action = $subroute;
}

try {
    switch ($action) {
        // --- 1. OVERVIEW & KPIS ---
        case '':
        case 'overview':
            $apartmentsCount = (int) $pdo->query('SELECT COUNT(*) FROM apartments WHERE status = "active"')->fetchColumn();
            $bookingsCount = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
            $messagesCount = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE status = "unread"')->fetchColumn();
            $postsCount = (int) $pdo->query('SELECT COUNT(*) FROM blog_posts WHERE status = "published"')->fetchColumn();
            
            $latestBookings = $pdo->query('SELECT b.*, a.title AS apartment_title FROM bookings b LEFT JOIN apartments a ON a.id = b.apartment_id ORDER BY b.id DESC LIMIT 5')->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => [
                    'kpis' => [
                        'apartments_count' => $apartmentsCount,
                        'bookings_count' => $bookingsCount,
                        'unread_messages' => $messagesCount,
                        'published_articles' => $postsCount,
                    ],
                    'latest_bookings' => $latestBookings,
                ],
                'timestamp' => date('c'),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        // --- 2. APARTMENTS LISTING ---
        case 'apartments':
            if ($method === 'GET') {
                $apartments = $pdo->query('SELECT * FROM apartments ORDER BY sort_order ASC, id ASC')->fetchAll();
                echo json_encode(['success' => true, 'data' => $apartments]);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            }
            break;

        // --- 3. SERVICES ---
        case 'services':
            $services = $pdo->query('SELECT * FROM services ORDER BY sort_order ASC, id ASC')->fetchAll();
            echo json_encode(['success' => true, 'data' => $services]);
            break;

        // --- 4. GALLERY ---
        case 'gallery':
            $gallery = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id ASC')->fetchAll();
            echo json_encode(['success' => true, 'data' => $gallery]);
            break;

        // --- 5. BLOG ---
        case 'blog':
            $blog = $pdo->query('SELECT * FROM blog_posts ORDER BY published_at DESC, id DESC')->fetchAll();
            echo json_encode(['success' => true, 'data' => $blog]);
            break;

        // --- 6. FAQ ---
        case 'faq':
            $faqs = $pdo->query('SELECT * FROM faqs ORDER BY sort_order ASC, id ASC')->fetchAll();
            echo json_encode(['success' => true, 'data' => $faqs]);
            break;

        // --- 7. SETTINGS ---
        case 'settings':
            if ($method === 'GET') {
                $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
                $settings = [];
                foreach ($rows as $r) {
                    $settings[$r['setting_key']] = $r['setting_value'];
                }
                echo json_encode(['success' => true, 'data' => $settings]);
            } elseif ($method === 'POST') {
                $payload = json_decode(file_get_contents('php://input'), true);
                if (is_array($payload)) {
                    $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value');
                    foreach ($payload as $k => $v) {
                        $stmt->execute([(string) $k, (string) $v]);
                    }
                    echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
                } else {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
                }
            }
            break;

        // --- 8. BOOKINGS & INQUIRIES ---
        case 'bookings':
            $bookings = $pdo->query('SELECT b.*, a.title AS apartment_title FROM bookings b LEFT JOIN apartments a ON a.id = b.apartment_id ORDER BY b.id DESC')->fetchAll();
            echo json_encode(['success' => true, 'data' => $bookings]);
            break;

        case 'messages':
            $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY id DESC')->fetchAll();
            echo json_encode(['success' => true, 'data' => $messages]);
            break;

        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => "Action '{$action}' not found."]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
    ]);
}
