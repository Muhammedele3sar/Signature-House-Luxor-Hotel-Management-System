<?php

declare(strict_types=1);

if (!defined('SHL_PMS_IN_PROCESS')) {
    header('Content-Type: application/json; charset=utf-8');
    $allowedOrigins = array_filter(array_map('trim', explode(',', getenv('ALLOWED_ORIGINS') ?: 'http://127.0.0.1:5173,http://localhost:5173,http://127.0.0.1:8080,https://signaturehouseluxor.com')));
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-User-Id, X-User-Role, X-User-Permissions, X-User-Language');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../database/migration.php';

// Autoload AI classes (simple PSR-4 style)
spl_autoload_register(function (string $class): void {
    $base = __DIR__ . '/../app/';
    $relative = str_replace('\\', '/', str_replace('Signature\\', '', $class));
    $file = $base . $relative . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

$dbConn = strtolower((string) (getenv('DB_CONNECTION') ?: 'sqlite'));
$dbPath = __DIR__ . '/../database/pms.sqlite';
$isNewDb = $dbConn === 'sqlite' && !file_exists($dbPath);

try {
    if ($dbConn === 'pgsql' || $dbConn === 'mysql') {
        $dbHost = getenv('DB_HOST') ?: '127.0.0.1';
        $dbPort = getenv('DB_PORT') ?: ($dbConn === 'pgsql' ? '5432' : '3306');
        $dbName = getenv('DB_DATABASE') ?: 'signature_pms';
        $dbUser = getenv('DB_USERNAME') ?: 'root';
        $dbPass = getenv('DB_PASSWORD') ?: '';
        $dsn = $dbConn === 'pgsql'
            ? "pgsql:host={$dbHost};port={$dbPort};dbname={$dbName}"
            : "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass);
    } else {
        $pdo = new PDO('sqlite:' . $dbPath);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    runMigration($pdo);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed', 'details' => $e->getMessage()]);
    exit;
}

function jsonResponse(mixed $data, int $status = 200): void {
    if (!defined('SHL_PMS_IN_PROCESS')) {
        http_response_code($status);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (defined('SHL_PMS_IN_PROCESS')) {
        throw new \RuntimeException('__SHL_JSON_DONE__');
    }
    exit;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function generateId(string $prefix = ''): string {
    return $prefix . bin2hex(random_bytes(8));
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$uri = rtrim($uri, '/') ?: '/';

// Health Check
if ($method === 'GET' && $uri === '/api/v1/health') {
    jsonResponse(['status' => 'ok', 'service' => 'Signature House Luxor PMS API', 'version' => '1.0.0']);
}

// ==================== AUTH & USERS ====================
$userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($userCount === 0) {
    $seedUsers = [
        ['u1', 'Mustafa (General Manager)', 'admin@signatureluxor.com', password_hash('password123', PASSWORD_DEFAULT), 'ADMIN', json_encode(['dashboard','front_desk','calendar','daily_chart','rooms','reservations','guests','payments','expenses','reports','channels','users','settings'])],
        ['u2', 'Hossam (Operations Manager)', 'manager@signatureluxor.com', password_hash('password123', PASSWORD_DEFAULT), 'MANAGER', json_encode(['dashboard','front_desk','calendar','daily_chart','rooms','reservations','guests','payments','expenses','reports','channels'])],
        ['u3', 'Mohamed (Reception Desk)', 'reception@signatureluxor.com', password_hash('password123', PASSWORD_DEFAULT), 'RECEPTIONIST', json_encode(['dashboard','front_desk','calendar','daily_chart','rooms','reservations','guests','payments'])],
    ];
    $ins = $pdo->prepare("INSERT INTO users (id, name, email, password, role, permissions, is_active, last_login) VALUES (?, ?, ?, ?, ?, ?, 1, ?)");
    foreach ($seedUsers as $su) {
        $ins->execute([$su[0], $su[1], $su[2], $su[3], $su[4], $su[5], date('Y-m-d H:i')]);
    }
}

if ($uri === '/api/v1/auth/login' && $method === 'POST') {
    $b = getJsonBody();
    $email = trim((string)($b['email'] ?? ''));
    $password = (string)($b['password'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['error' => 'Invalid email or password'], 401);
    }
    if (!(int)$user['is_active']) {
        jsonResponse(['error' => 'Account is disabled'], 403);
    }
    $pdo->prepare("UPDATE users SET last_login = ? WHERE id = ?")->execute([date('Y-m-d H:i'), $user['id']]);
    unset($user['password']);
    $user['permissions'] = json_decode($user['permissions'], true) ?: [];
    $user['isActive'] = (bool)$user['is_active'];
    jsonResponse(['data' => $user]);
}

if ($uri === '/api/v1/users' && $method === 'GET') {
    $rows = $pdo->query("SELECT id, name, email, role, permissions, is_active AS isActive, last_login AS lastLogin FROM users ORDER BY name ASC")->fetchAll();
    foreach ($rows as &$r) {
        $r['permissions'] = json_decode($r['permissions'], true) ?: [];
        $r['isActive'] = (bool)$r['isActive'];
    }
    jsonResponse(['data' => $rows]);
}

if ($uri === '/api/v1/users' && $method === 'POST') {
    $b = getJsonBody();
    $id = generateId('u-');
    $stmt = $pdo->prepare("INSERT INTO users (id, name, email, password, role, permissions, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $id,
        $b['name'] ?? '',
        $b['email'] ?? '',
        password_hash((string)($b['password'] ?? 'password123'), PASSWORD_DEFAULT),
        $b['role'] ?? 'RECEPTIONIST',
        json_encode($b['permissions'] ?? []),
        isset($b['isActive']) ? (int)$b['isActive'] : 1
    ]);
    jsonResponse(['data' => ['id' => $id, 'name' => $b['name'] ?? '', 'email' => $b['email'] ?? '', 'role' => $b['role'] ?? 'RECEPTIONIST', 'permissions' => $b['permissions'] ?? [], 'isActive' => true]], 201);
}

if (preg_match('#^/api/v1/users/([^/]+)$#', $uri, $m)) {
    $id = $m[1];
    if ($method === 'PUT' || $method === 'PATCH') {
        $b = getJsonBody();
        $stmt = $pdo->prepare("UPDATE users SET name = COALESCE(?, name), email = COALESCE(?, email), role = COALESCE(?, role), permissions = COALESCE(?, permissions), is_active = COALESCE(?, is_active) WHERE id = ?");
        $stmt->execute([
            $b['name'] ?? null,
            $b['email'] ?? null,
            $b['role'] ?? null,
            isset($b['permissions']) ? json_encode($b['permissions']) : null,
            isset($b['isActive']) ? (int)$b['isActive'] : null,
            $id
        ]);
        jsonResponse(['success' => true]);
    }
    if ($method === 'DELETE') {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }
}

// ==================== ROOMS ====================
if ($uri === '/api/v1/rooms' && $method === 'GET') {
    $stmt = $pdo->query("
        SELECT r.id, r.room_number AS roomNumber, f.floor_number AS floor, f.name_en AS floorLabel,
               rt.name_en AS type, rt.bed_configuration AS beds, rt.base_rate_egp AS baseRateEGP,
               r.operational_status AS operationalStatus, r.is_blocked AS isBlocked
        FROM rooms r
        LEFT JOIN floors f ON r.floor_id = f.id
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        ORDER BY r.room_number ASC
    ");
    $rows = $stmt->fetchAll();

    // Mapping photos for 25 units
    $photoMap = [
        '101' => '/rooms/DSC07759.jpg', '102' => '/rooms/DSC07760.jpg', '103' => '/rooms/DSC07762.jpg',
        '104' => '/rooms/DSC07764.jpg', '105' => '/rooms/DSC07766.jpg', '106' => '/rooms/DSC07768.jpg',
        '107' => '/rooms/DSC07771.jpg', '108' => '/rooms/DSC07773.jpg', '109' => '/rooms/DSC07775.jpg',
        '201' => '/rooms/DSC07778.jpg', '202' => '/rooms/DSC07780.jpg', '203' => '/rooms/DSC07782.jpg',
        '204' => '/rooms/DSC07784.jpg', '205' => '/rooms/DSC07786.jpg', '206' => '/rooms/DSC07789.jpg',
        '207' => '/rooms/DSC07790.jpg', '208' => '/rooms/DSC07792.jpg',
        '301' => '/rooms/DSC07794.jpg', '302' => '/rooms/DSC07796.jpg', '303' => '/rooms/DSC07798.jpg',
        '304' => '/rooms/DSC07800.jpg', '305' => '/rooms/DSC07802.jpg', '306' => '/rooms/DSC07805.jpg',
        '307' => '/rooms/DSC07806.jpg', '308' => '/rooms/DSC07808.jpg',
    ];

    foreach ($rows as &$row) {
        $row['floor'] = (int)$row['floor'];
        $row['baseRateEGP'] = (float)$row['baseRateEGP'];
        $row['isBlocked'] = (bool)$row['isBlocked'];
        $row['image'] = $photoMap[$row['roomNumber']] ?? '/rooms/DSC07759.jpg';
    }
    jsonResponse(['data' => $rows]);
}

if (preg_match('#^/api/v1/rooms/([^/]+)$#', $uri, $m) && ($method === 'PUT' || $method === 'PATCH')) {
    $id = $m[1];
    $body = getJsonBody();
    $stmt = $pdo->prepare("UPDATE rooms SET operational_status = COALESCE(?, operational_status), is_blocked = COALESCE(?, is_blocked) WHERE id = ?");
    $stmt->execute([
        $body['operationalStatus'] ?? null,
        isset($body['isBlocked']) ? (int)$body['isBlocked'] : null,
        $id
    ]);
    jsonResponse(['success' => true]);
}

// ==================== GUESTS ====================
if ($uri === '/api/v1/guests' && $method === 'GET') {
    $rows = $pdo->query("
        SELECT id, full_name AS fullName, phone, email, nationality, id_type AS idType, id_number AS idNumber
        FROM guests ORDER BY full_name ASC
    ")->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($uri === '/api/v1/guests' && $method === 'POST') {
    $b = getJsonBody();
    $id = generateId('g-');
    $stmt = $pdo->prepare("INSERT INTO guests (id, full_name, phone, email, nationality, id_type, id_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $id,
        $b['fullName'] ?? '',
        $b['phone'] ?? '',
        $b['email'] ?? null,
        $b['nationality'] ?? null,
        $b['idType'] ?? 'passport',
        $b['idNumber'] ?? null
    ]);
    jsonResponse(['data' => array_merge(['id' => $id, 'totalStays' => 0], $b)], 201);
}

if (preg_match('#^/api/v1/guests/([^/]+)$#', $uri, $m)) {
    $id = $m[1];
    if ($method === 'PUT' || $method === 'PATCH') {
        $b = getJsonBody();
        $stmt = $pdo->prepare("UPDATE guests SET full_name = COALESCE(?, full_name), phone = COALESCE(?, phone), email = COALESCE(?, email), nationality = COALESCE(?, nationality), id_type = COALESCE(?, id_type), id_number = COALESCE(?, id_number) WHERE id = ?");
        $stmt->execute([$b['fullName'] ?? null, $b['phone'] ?? null, $b['email'] ?? null, $b['nationality'] ?? null, $b['idType'] ?? null, $b['idNumber'] ?? null, $id]);
        jsonResponse(['success' => true]);
    }
    if ($method === 'DELETE') {
        $pdo->prepare("DELETE FROM guests WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }
}

// ==================== RESERVATIONS ====================
if ($uri === '/api/v1/reservations' && $method === 'GET') {
    $rows = $pdo->query("
        SELECT r.id, r.reference_no AS referenceNo, r.guest_id AS guestId,
               COALESCE(g.full_name, 'Guest') AS guestName, COALESCE(g.phone, '') AS guestPhone,
               r.room_id AS roomId, COALESCE(rm.room_number, '') AS roomNumber,
               r.check_in_date AS checkIn, r.check_out_date AS checkOut,
               r.guests_count AS guestsCount, r.booking_type AS bookingType,
               r.company_or_group_name AS companyOrGroupName, r.booking_source AS source,
               r.status, r.nightly_rate AS nightlyRate, r.total_amount AS totalAmount,
               r.discount_amount AS discount, r.amount_paid AS amountPaid,
               r.balance_due AS balanceDue, r.payment_status AS paymentStatus,
               r.remarks, r.created_at AS createdAt, r.updated_at AS updatedAt
        FROM reservations r
        LEFT JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        ORDER BY r.created_at DESC
    ")->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($uri === '/api/v1/reservations' && $method === 'POST') {
    $b = getJsonBody();
    $roomId = $b['roomId'] ?? '';
    $checkIn = $b['checkIn'] ?? '';
    $checkOut = $b['checkOut'] ?? '';

    // Overlap check
    $overlap = $pdo->prepare("
        SELECT COUNT(*) FROM reservations
        WHERE room_id = ? AND status != 'cancelled'
          AND check_in_date < ? AND check_out_date > ?
    ");
    $overlap->execute([$roomId, $checkOut, $checkIn]);
    if ((int)$overlap->fetchColumn() > 0) {
        jsonResponse(['error' => 'Room is already booked for the selected dates.'], 409);
    }

    $id = generateId('res-');
    $now = date('c');
    $stmt = $pdo->prepare("
        INSERT INTO reservations (
            id, reference_no, guest_id, room_id, check_in_date, check_out_date,
            guests_count, booking_type, company_or_group_name, booking_source, status,
            nightly_rate, total_amount, discount_amount, amount_paid, balance_due,
            payment_status, remarks, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $id,
        $b['referenceNo'] ?? ('SHL-' . substr((string)time(), -6)),
        $b['guestId'] ?? '',
        $roomId,
        $checkIn,
        $checkOut,
        (int)($b['guestsCount'] ?? 1),
        $b['bookingType'] ?? 'individual',
        $b['companyOrGroupName'] ?? null,
        $b['source'] ?? 'reception',
        $b['status'] ?? 'confirmed',
        (float)($b['nightlyRate'] ?? 0),
        (float)($b['totalAmount'] ?? 0),
        (float)($b['discount'] ?? 0),
        (float)($b['amountPaid'] ?? 0),
        (float)($b['balanceDue'] ?? 0),
        $b['paymentStatus'] ?? 'pending',
        $b['remarks'] ?? null,
        $now,
        $now
    ]);
    jsonResponse(['data' => array_merge(['id' => $id, 'createdAt' => $now, 'updatedAt' => $now], $b)], 201);
}

if (preg_match('#^/api/v1/reservations/([^/]+)$#', $uri, $m)) {
    $id = $m[1];
    if ($method === 'DELETE') {
        $pdo->prepare("DELETE FROM reservations WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        $b = getJsonBody();
        $stmt = $pdo->prepare("
            UPDATE reservations SET
                status = COALESCE(?, status),
                check_in_date = COALESCE(?, check_in_date),
                check_out_date = COALESCE(?, check_out_date),
                guests_count = COALESCE(?, guests_count),
                booking_type = COALESCE(?, booking_type),
                company_or_group_name = COALESCE(?, company_or_group_name),
                total_amount = COALESCE(?, total_amount),
                amount_paid = COALESCE(?, amount_paid),
                balance_due = COALESCE(?, balance_due),
                payment_status = COALESCE(?, payment_status),
                remarks = COALESCE(?, remarks),
                updated_at = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $b['status'] ?? null,
            $b['checkIn'] ?? null,
            $b['checkOut'] ?? null,
            $b['guestsCount'] ?? null,
            $b['bookingType'] ?? null,
            $b['companyOrGroupName'] ?? null,
            $b['totalAmount'] ?? null,
            $b['amountPaid'] ?? null,
            $b['balanceDue'] ?? null,
            $b['paymentStatus'] ?? null,
            $b['remarks'] ?? null,
            date('c'),
            $id
        ]);
        jsonResponse(['success' => true]);
    }
}

// ==================== PAYMENTS ====================
if ($uri === '/api/v1/payments' && $method === 'GET') {
    $rows = $pdo->query("SELECT id, reservation_id AS reservationId, amount, currency, method, transaction_ref AS transactionRef, notes, recorded_by AS recordedBy, created_at AS date FROM payments ORDER BY created_at DESC")->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($uri === '/api/v1/payments' && $method === 'POST') {
    $b = getJsonBody();
    $id = generateId('pay-');
    $now = date('Y-m-d');
    $stmt = $pdo->prepare("INSERT INTO payments (id, reservation_id, amount, currency, method, transaction_ref, notes, recorded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $id,
        $b['reservationId'] ?? '',
        (float)($b['amount'] ?? 0),
        $b['currency'] ?? 'EGP',
        $b['method'] ?? 'cash',
        $b['transactionRef'] ?? null,
        $b['notes'] ?? null,
        $b['recordedBy'] ?? 'Admin',
        $now
    ]);
    jsonResponse(['data' => array_merge(['id' => $id, 'date' => $now, 'status' => 'completed'], $b)], 201);
}

if (preg_match('#^/api/v1/payments/([^/]+)$#', $uri, $m)) {
    $id = $m[1];
    if ($method === 'PUT' || $method === 'PATCH') {
        $b = getJsonBody();
        $stmt = $pdo->prepare("UPDATE payments SET amount = COALESCE(?, amount), method = COALESCE(?, method), transaction_ref = COALESCE(?, transaction_ref), notes = COALESCE(?, notes), recorded_by = COALESCE(?, recorded_by) WHERE id = ?");
        $stmt->execute([$b['amount'] ?? null, $b['method'] ?? null, $b['transactionRef'] ?? null, $b['notes'] ?? null, $b['recordedBy'] ?? null, $id]);
        jsonResponse(['success' => true]);
    }
    if ($method === 'DELETE') {
        $pdo->prepare("DELETE FROM payments WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }
}

// ==================== EXPENSES ====================
if ($uri === '/api/v1/expenses' && $method === 'GET') {
    $rows = $pdo->query("SELECT id, title, category, amount, currency, expense_date AS date, receipt_ref AS receiptRef, recorded_by AS recordedBy FROM expenses ORDER BY expense_date DESC")->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($uri === '/api/v1/expenses' && $method === 'POST') {
    $b = getJsonBody();
    $id = generateId('exp-');
    $stmt = $pdo->prepare("INSERT INTO expenses (id, title, category, amount, currency, expense_date, receipt_ref, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id, $b['title'] ?? '', $b['category'] ?? 'General', (float)($b['amount'] ?? 0), $b['currency'] ?? 'EGP', $b['date'] ?? date('Y-m-d'), $b['receiptRef'] ?? null, $b['recordedBy'] ?? 'Admin']);
    jsonResponse(['data' => array_merge(['id' => $id], $b)], 201);
}

if (preg_match('#^/api/v1/expenses/([^/]+)$#', $uri, $m)) {
    $id = $m[1];
    if ($method === 'PUT' || $method === 'PATCH') {
        $b = getJsonBody();
        $stmt = $pdo->prepare("UPDATE expenses SET title = COALESCE(?, title), category = COALESCE(?, category), amount = COALESCE(?, amount), expense_date = COALESCE(?, expense_date), receipt_ref = COALESCE(?, receipt_ref) WHERE id = ?");
        $stmt->execute([$b['title'] ?? null, $b['category'] ?? null, $b['amount'] ?? null, $b['date'] ?? null, $b['receiptRef'] ?? null, $id]);
        jsonResponse(['success' => true]);
    }
    if ($method === 'DELETE') {
        $pdo->prepare("DELETE FROM expenses WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }
}

// ==================== SYSTEM SETTINGS ====================
if ($uri === '/api/v1/settings' && $method === 'GET') {
    $row = $pdo->query("SELECT settings_json FROM system_settings WHERE id = 1")->fetch();
    jsonResponse(['data' => $row ? json_decode($row['settings_json'], true) : null]);
}

if ($uri === '/api/v1/settings' && ($method === 'PUT' || $method === 'POST')) {
    $b = getJsonBody();
    $json = json_encode($b, JSON_UNESCAPED_UNICODE);
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $stmt = $pdo->prepare("INSERT INTO system_settings (id, settings_json) VALUES (1, ?) ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json)");
    } else {
        $stmt = $pdo->prepare("INSERT INTO system_settings (id, settings_json) VALUES (1, ?) ON CONFLICT(id) DO UPDATE SET settings_json = excluded.settings_json");
    }
    $stmt->execute([$json]);
    jsonResponse(['success' => true, 'data' => $b]);
}

// POST /api/v1/system/reset — Full System Factory Reset (clears transactions, resets room statuses)
if ($uri === '/api/v1/system/reset' && $method === 'POST') {
    $pdo->beginTransaction();
    try {
        $pdo->exec("DELETE FROM payments");
        $pdo->exec("DELETE FROM expenses");
        $pdo->exec("DELETE FROM reservations");
        $pdo->exec("DELETE FROM guests");
        $pdo->exec("DELETE FROM ai_messages");
        $pdo->exec("DELETE FROM ai_conversations");
        $pdo->exec("DELETE FROM ai_audit_logs");
        // Reset all rooms to clean and unblocked
        $pdo->exec("UPDATE rooms SET operational_status = 'clean', is_blocked = 0");
        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'System transactions reset successfully']);
    } catch (\Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

// ==================== SIGNATURE AI ENDPOINTS ====================

/**
 * Resolve authenticated user from request headers.
 * Headers set by frontend after login (X-User-Id, X-User-Role, X-User-Permissions).
 * We re-verify the user exists in DB to prevent spoofing.
 */
function getAuthenticatedUser(PDO $pdo): ?array {
    $userId = $_SERVER['HTTP_X_USER_ID'] ?? '';
    if (empty($userId)) return null;

    $stmt = $pdo->prepare("SELECT id, name, email, role, permissions, is_active FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !(int)$user['is_active']) return null;

    $user['permissions'] = json_decode($user['permissions'], true) ?: [];
    $user['language'] = $_SERVER['HTTP_X_USER_LANGUAGE'] ?? 'en';

    return $user;
}

// POST /api/v1/ai/conversations — create new conversation
if ($uri === '/api/v1/ai/conversations' && $method === 'POST') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    $orchestrator = new \Signature\Ai\AiOrchestrator($pdo, $user);
    jsonResponse(['data' => $orchestrator->createConversation()], 201);
}

// GET /api/v1/ai/conversations — list user conversations
if ($uri === '/api/v1/ai/conversations' && $method === 'GET') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    $orchestrator = new \Signature\Ai\AiOrchestrator($pdo, $user);
    jsonResponse(['data' => $orchestrator->listConversations()]);
}

// GET /api/v1/ai/conversations/{id}/messages
if (preg_match('#^/api/v1/ai/conversations/([^/]+)/messages$#', $uri, $aiM) && $method === 'GET') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    try {
        $orchestrator = new \Signature\Ai\AiOrchestrator($pdo, $user);
        jsonResponse(['data' => $orchestrator->getMessages($aiM[1])]);
    } catch (\RuntimeException $e) {
        jsonResponse(['error' => $e->getMessage()], 403);
    }
}

// DELETE /api/v1/ai/conversations/{id}
if (preg_match('#^/api/v1/ai/conversations/([^/]+)$#', $uri, $aiM) && $method === 'DELETE') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    try {
        $orchestrator = new \Signature\Ai\AiOrchestrator($pdo, $user);
        $orchestrator->deleteConversation($aiM[1]);
        jsonResponse(['success' => true]);
    } catch (\RuntimeException $e) {
        jsonResponse(['error' => $e->getMessage()], 403);
    }
}

// POST /api/v1/ai/chat — main chat endpoint
if ($uri === '/api/v1/ai/chat' && $method === 'POST') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    // Rate limiting: check last N messages in last minute per user
    $rateLimitStmt = $pdo->prepare("
        SELECT COUNT(*) FROM ai_messages m
        JOIN ai_conversations c ON m.conversation_id = c.id
        WHERE c.user_id = ? AND m.role = 'user'
          AND m.created_at >= datetime('now', '-1 minute')
    ");
    $rateLimitStmt->execute([$user['id']]);
    $recentCount = (int)$rateLimitStmt->fetchColumn();

    $rateLimit = \Signature\Ai\AiConfig::getRateLimitPerMinute();
    if ($recentCount >= $rateLimit) {
        jsonResponse(['error' => 'Rate limit exceeded. Please wait a moment before sending another message.'], 429);
    }

    $body = getJsonBody();
    $conversationId = $body['conversation_id'] ?? '';
    $userMessage    = $body['message'] ?? '';

    if (empty($userMessage)) {
        jsonResponse(['error' => 'message is required'], 400);
    }
    if (empty($conversationId)) {
        jsonResponse(['error' => 'conversation_id is required'], 400);
    }

    try {
        $orchestrator = new \Signature\Ai\AiOrchestrator($pdo, $user);
        $result = $orchestrator->chat($conversationId, $userMessage);
        jsonResponse(['data' => $result]);
    } catch (\Throwable $e) {
        jsonResponse(['error' => 'AI processing error: ' . $e->getMessage()], 500);
    }
}

// GET /api/v1/ai/alerts — operational alerts
if ($uri === '/api/v1/ai/alerts' && $method === 'GET') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    $orchestrator = new \Signature\Ai\AiOrchestrator($pdo, $user);
    jsonResponse(['data' => $orchestrator->getAlerts()]);
}

// GET /api/v1/ai/suggested-questions — context-aware suggestions
if ($uri === '/api/v1/ai/suggested-questions' && $method === 'GET') {
    $user = getAuthenticatedUser($pdo);
    if (!$user) jsonResponse(['error' => 'Unauthorized'], 401);

    $lang = $_SERVER['HTTP_X_USER_LANGUAGE'] ?? 'en';
    $today = date('Y-m-d');

    $suggestions = $lang === 'ar' ? [
        ['text' => 'ما هو معدل الإشغال اليوم؟', 'icon' => 'chart'],
        ['text' => 'أرِني الوصول اليوم', 'icon' => 'arrivals'],
        ['text' => 'ما إيرادات هذا الشهر؟', 'icon' => 'revenue'],
        ['text' => 'الحجوزات التي لها رصيد معلق', 'icon' => 'payments'],
        ['text' => 'الغرف التي تحتاج تنظيف', 'icon' => 'rooms'],
        ['text' => 'قارن إيرادات هذا الشهر بالشهر الماضي', 'icon' => 'compare'],
        ['text' => 'مَن يغادر اليوم؟', 'icon' => 'departures'],
        ['text' => 'الغرف المتاحة حالياً', 'icon' => 'availability'],
    ] : [
        ['text' => "What is today's occupancy rate?", 'icon' => 'chart'],
        ['text' => "Show today's arrivals", 'icon' => 'arrivals'],
        ['text' => 'What is this month\'s revenue?', 'icon' => 'revenue'],
        ['text' => 'Reservations with outstanding balances', 'icon' => 'payments'],
        ['text' => 'Which rooms need cleaning?', 'icon' => 'rooms'],
        ['text' => 'Compare this month vs last month revenue', 'icon' => 'compare'],
        ['text' => "Who is departing today?", 'icon' => 'departures'],
        ['text' => 'Which rooms are available now?', 'icon' => 'availability'],
    ];

    jsonResponse(['data' => $suggestions]);
}

// ==================== PUBLIC CHANNEL API ====================
if ($uri === '/api/v1/public/availability' && $method === 'GET') {
    $checkIn = $_GET['check_in'] ?? date('Y-m-d');
    $checkOut = $_GET['check_out'] ?? date('Y-m-d', strtotime('+1 day'));
    $stmt = $pdo->prepare("
        SELECT r.id, r.room_number AS roomNumber, rt.id AS roomTypeId, rt.name_en AS type, rt.base_rate_egp AS baseRateEGP
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE r.is_blocked = 0
          AND r.id NOT IN (
              SELECT room_id FROM reservations
              WHERE status != 'cancelled' AND check_in_date < ? AND check_out_date > ?
          )
        ORDER BY r.room_number ASC
    ");
    $stmt->execute([$checkOut, $checkIn]);
    jsonResponse(['checkIn' => $checkIn, 'checkOut' => $checkOut, 'availableRooms' => $stmt->fetchAll()]);
}

if ($uri === '/api/v1/public/reservations' && $method === 'POST') {
    if (!defined('SHL_PMS_IN_PROCESS')) {
        $expectedKey = getenv('PMS_API_KEY') ?: 'shl_live_sec_99a8b712c4d5e6f7a8b9';
        $providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
        if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
            jsonResponse(['error' => 'Unauthorized: Invalid or missing X-API-Key'], 401);
        }
    }
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    $guestName = trim((string) ($input['guest_name'] ?? $input['customer_name'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? $input['customer_phone'] ?? ''));
    $email = trim((string) ($input['email'] ?? $input['customer_email'] ?? ''));
    $checkIn = trim((string) ($input['check_in'] ?? ''));
    $checkOut = trim((string) ($input['check_out'] ?? ''));
    $guestsCount = (int) ($input['guests_count'] ?? $input['adults'] ?? 1);
    $remarks = trim((string) ($input['remarks'] ?? $input['notes'] ?? ''));
    $requestedRoomTypeId = trim((string) ($input['room_type_id'] ?? ''));
    $requestedApartmentSlug = trim((string) ($input['apartment_slug'] ?? ''));

    if ($guestName === '' || $phone === '' || $checkIn === '' || $checkOut === '') {
        jsonResponse(['error' => 'Missing required fields: guest_name, phone, check_in, check_out'], 422);
    }

    if (strtotime($checkIn) === false || strtotime($checkOut) === false || $checkIn >= $checkOut) {
        jsonResponse(['error' => 'Invalid check-in or check-out dates'], 422);
    }

    // Map apartment slug if room_type_id not passed
    if ($requestedRoomTypeId === '' && $requestedApartmentSlug !== '') {
        $slugMap = [
            'deluxe-apartment' => 'rt_large',
            'family-apartment' => 'rt_apt',
            'nile-view-apartment' => 'rt_apt',
            'superior-studio' => 'rt_single',
            'executive-apartment' => 'rt_apt',
            'comfort-suite' => 'rt_twin'
        ];
        $requestedRoomTypeId = $slugMap[$requestedApartmentSlug] ?? 'rt_large';
    }

    // Find available room in room_type_id or any available room
    $findSql = "
        SELECT r.id, r.room_number, rt.base_rate_egp, rt.name_en
        FROM rooms r
        JOIN room_types rt ON r.room_type_id = rt.id
        WHERE r.is_blocked = 0
    ";
    $params = [$checkOut, $checkIn];
    if ($requestedRoomTypeId !== '') {
        $findSql .= " AND r.room_type_id = ?";
        $params[] = $requestedRoomTypeId;
    }
    $findSql .= "
        AND r.id NOT IN (
            SELECT room_id FROM reservations
            WHERE status != 'cancelled' AND check_in_date < ? AND check_out_date > ?
        )
        LIMIT 1
    ";
    // execute with correct order
    $execParams = [$checkOut, $checkIn];
    if ($requestedRoomTypeId !== '') {
        $execParams = [$requestedRoomTypeId, $checkOut, $checkIn];
        $findSql = "
            SELECT r.id, r.room_number, rt.base_rate_egp, rt.name_en
            FROM rooms r
            JOIN room_types rt ON r.room_type_id = rt.id
            WHERE r.is_blocked = 0 AND r.room_type_id = ?
            AND r.id NOT IN (
                SELECT room_id FROM reservations
                WHERE status != 'cancelled' AND check_in_date < ? AND check_out_date > ?
            )
            LIMIT 1
        ";
    }

    $findStmt = $pdo->prepare($findSql);
    $findStmt->execute($execParams);
    $selectedRoom = $findStmt->fetch(PDO::FETCH_ASSOC);

    if (!$selectedRoom) {
        // Fallback: check any available room in hotel
        $fallbackStmt = $pdo->prepare("
            SELECT r.id, r.room_number, rt.base_rate_egp, rt.name_en
            FROM rooms r
            JOIN room_types rt ON r.room_type_id = rt.id
            WHERE r.is_blocked = 0
            AND r.id NOT IN (
                SELECT room_id FROM reservations
                WHERE status != 'cancelled' AND check_in_date < ? AND check_out_date > ?
            )
            LIMIT 1
        ");
        $fallbackStmt->execute([$checkOut, $checkIn]);
        $selectedRoom = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$selectedRoom) {
        jsonResponse([
            'error' => 'No rooms available for the selected dates',
            'check_in' => $checkIn,
            'check_out' => $checkOut
        ], 409);
    }

    // ACID Transaction for Reservation Creation
    $pdo->beginTransaction();
    try {
        // 1. Guest Record
        $guestStmt = $pdo->prepare("SELECT id FROM guests WHERE phone = ? LIMIT 1");
        $guestStmt->execute([$phone]);
        $existingGuestId = $guestStmt->fetchColumn();

        if ($existingGuestId) {
            $guestId = $existingGuestId;
            $updateGuest = $pdo->prepare("UPDATE guests SET full_name = ?, email = ? WHERE id = ?");
            $updateGuest->execute([$guestName, $email, $guestId]);
        } else {
            $guestId = 'g_' . substr(md5(uniqid((string) mt_rand(), true)), 0, 12);
            $insertGuest = $pdo->prepare("INSERT INTO guests (id, full_name, phone, email) VALUES (?, ?, ?, ?)");
            $insertGuest->execute([$guestId, $guestName, $phone, $email]);
        }

        // 2. Reservation Calculation
        $nights = max(1, (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400));
        $nightlyRate = (float) ($selectedRoom['base_rate_egp'] ?? 1000);
        $totalAmount = $nights * $nightlyRate;
        $referenceNo = 'SHL-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));

        $resId = 'res_' . substr(md5(uniqid((string) mt_rand(), true)), 0, 12);
        $now = date('Y-m-d H:i:s');

        $insRes = $pdo->prepare("
            INSERT INTO reservations (
                id, reference_no, guest_id, room_id, check_in_date, check_out_date,
                guests_count, booking_type, booking_source, status,
                nightly_rate, total_amount, discount_amount, amount_paid, balance_due,
                payment_status, remarks, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, 'individual', 'official_website', 'confirmed',
                ?, ?, 0, 0, ?,
                'unpaid', ?, ?, ?
            )
        ");
        $insRes->execute([
            $resId, $referenceNo, $guestId, $selectedRoom['id'], $checkIn, $checkOut,
            $guestsCount,
            $nightlyRate, $totalAmount, $totalAmount,
            $remarks, $now, $now
        ]);

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Reservation created successfully',
            'reservation' => [
                'reference_no' => $referenceNo,
                'room_number' => $selectedRoom['room_number'],
                'room_type' => $selectedRoom['name_en'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'total_amount' => $totalAmount,
                'currency' => 'EGP',
                'status' => 'confirmed'
            ]
        ], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Failed to create reservation: ' . $e->getMessage()], 500);
    }
}

if ($uri === '/api/v1/public/booking-status' && $method === 'GET') {
    $ref = trim((string) ($_GET['reference_no'] ?? $_GET['ref'] ?? ''));
    $phone = trim((string) ($_GET['phone'] ?? ''));

    if ($ref === '') {
        jsonResponse(['error' => 'Reference number is required'], 400);
    }

    $sql = "
        SELECT r.reference_no, r.check_in_date, r.check_out_date, r.guests_count,
               r.status, r.nightly_rate, r.total_amount, r.payment_status,
               rm.room_number, rt.name_en AS room_type, g.full_name AS guest_name, g.phone
        FROM reservations r
        JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        WHERE r.reference_no = ?
    ";
    $params = [$ref];
    if ($phone !== '') {
        $sql .= " AND g.phone = ?";
        $params[] = $phone;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$res) {
        jsonResponse(['error' => 'Reservation not found or phone number does not match'], 404);
    }

    jsonResponse(['reservation' => $res]);
}

// ==================== PMS WEBSITE MANAGEMENT API ====================
if ($uri === '/api/v1/website/overview' && $method === 'GET') {
    $pagesCount = (int) $pdo->query("SELECT COUNT(*) FROM website_pages")->fetchColumn();
    $accommodationsCount = (int) $pdo->query("SELECT COUNT(*) FROM website_accommodations")->fetchColumn();
    $servicesCount = (int) $pdo->query("SELECT COUNT(*) FROM website_services")->fetchColumn();
    $webBookingsCount = (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE booking_source = 'official_website'")->fetchColumn();

    jsonResponse([
        'stats' => [
            'pages' => $pagesCount,
            'accommodations' => $accommodationsCount,
            'services' => $servicesCount,
            'website_reservations' => $webBookingsCount
        ],
        'sync_status' => 'synced',
        'last_updated' => date('Y-m-d H:i:s')
    ]);
}

if ($uri === '/api/v1/website/pages' && $method === 'GET') {
    $pages = $pdo->query("SELECT * FROM website_pages ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
    jsonResponse(['pages' => $pages]);
}

if ($uri === '/api/v1/website/accommodations' && $method === 'GET') {
    $accommodations = $pdo->query("SELECT * FROM website_accommodations ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
    jsonResponse(['accommodations' => $accommodations]);
}

if ($uri === '/api/v1/website/services' && $method === 'GET') {
    $services = $pdo->query("SELECT * FROM website_services ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
    jsonResponse(['services' => $services]);
}

if ($uri === '/api/v1/website/settings' && $method === 'GET') {
    $settings = $pdo->query("SELECT key, value FROM website_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    jsonResponse(['settings' => $settings]);
}

if ($uri === '/api/v1/website/settings' && $method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $stmt = $pdo->prepare("INSERT INTO website_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
    } else {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO website_settings (key, value) VALUES (?, ?)");
    }
    foreach ($body as $k => $v) {
        $stmt->execute([(string) $k, (string) $v]);
    }
    jsonResponse(['success' => true, 'message' => 'Settings saved successfully']);
}

jsonResponse(['error' => 'Endpoint not found', 'path' => $uri], 404);
