<?php
require_once __DIR__ . '/../inc/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(ADMIN_SESSION_NAME);
    session_start();
}

function admin_user(): ?array
{
    return $_SESSION['admin_user'] ?? null;
}

function require_admin(): void
{
    if (!admin_user()) {
        header('Location: /dashboard/login/');
        exit;
    }
}

function admin_can(string $module, string $action = 'view'): bool
{
    $user = admin_user();

    if (!$user) {
        return false;
    }

    if ($module === 'dashboard' && $action === 'view') {
        return true;
    }

    if (($user['role'] ?? '') === 'super_admin') {
        return true;
    }

    $permissions = $user['permissions'] ?? [];

    if (is_string($permissions)) {
        $permissions = json_decode($permissions, true) ?: [];
    }

    return !empty($permissions[$module][$action]) || !empty($permissions['all'][$action]);
}

function require_permission(string $module, string $action = 'view'): void
{
    if (!admin_can($module, $action)) {
        http_response_code(403);
        echo '<div class="admin-card admin-empty"><h2>Access denied</h2><p>You do not have permission to open this section.</p></div>';
        include __DIR__ . '/admin-footer.php';
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid request token');
    }
}

function admin_flash(string $message, string $type = 'success'): void
{
    $_SESSION['admin_flash'][] = [
        'message' => $message,
        'type' => $type,
    ];
}

function admin_flashes(): array
{
    $items = $_SESSION['admin_flash'] ?? [];
    unset($_SESSION['admin_flash']);

    return $items;
}

function admin_redirect(string $path): never
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        header('Location: ' . $path);
        exit;
    }

    $safePath = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
    echo '<script>window.location.replace(\'' . $safePath . '\');</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safePath . '"></noscript>';
    exit;
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text, 'UTF-8'));
    $text = preg_replace('/[^a-z0-9\x{0600}-\x{06FF}]+/iu', '-', $text);
    $text = trim((string) $text, '-');

    return $text !== '' ? $text : uniqid('item-', false);
}

function admin_status_value(string $value, array $allowed, string $default): string
{
    return in_array($value, $allowed, true) ? $value : $default;
}

function normalize_upload_path(?string $path): string
{
    $path = trim((string) $path);

    if ($path === '') {
        return '';
    }

    $path = str_replace('\\', '/', $path);
    $path = strtok($path, '?#') ?: $path;
    $path = rawurldecode($path);
    $path = preg_replace('#^https?://[^/]+/#i', '', $path);
    $path = ltrim($path, '/');
    $path = preg_replace('#\.\./#', '', $path);
    $path = preg_replace('#/+#', '/', $path);

    $path = preg_replace('#(^|/)thumbs/#i', '$1source/', $path);
    $path = preg_replace('#_thumb(?=\.[a-z0-9]+$)#i', '', $path);

    $patterns = [
        '#^(?:signaturehouse_project/)?uploads/#i',
        '#^(?:admin/)?tinymce/filemanager/source/#i',
        '#^tinymce/filemanager/source/#i',
        '#^filemanager/source/#i',
        '#^source/#i',
        '#^(?:admin/)?tinymce/filemanager/userfiles/#i',
        '#^tinymce/filemanager/userfiles/#i',
        '#^filemanager/userfiles/#i',
    ];

    foreach ($patterns as $pattern) {
        $path = preg_replace($pattern, '', $path);
    }

    return trim($path, '/');
}

function upload_image(string $field, string $folder, ?string $old = null): ?string
{
    if (empty($_FILES[$field]['name'])) {
        return $old;
    }

    $file = $_FILES[$field];

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $old;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $mime = mime_content_type($file['tmp_name']);

    if (!isset($allowed[$mime])) {
        return $old;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return $old;
    }

    $dir = UPLOAD_PATH . '/' . trim($folder, '/');

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return $old;
    }

    return trim($folder, '/') . '/' . $name;
}

function admin_image_src(?string $path): string
{
    $path = normalize_upload_path($path);

    if ($path === '') {
        return '/assets/images/logo.png';
    }

    return '/uploads/' . h($path);
}

function ensure_unique_slug(PDO $pdo, string $table, string $slug, int $ignoreId = 0): string
{
    $base = $slug !== '' ? $slug : uniqid('item-', false);
    $candidate = $base;
    $i = 2;

    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$candidate];

        if ($ignoreId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }

        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        if (!$stmt->fetch()) {
            return $candidate;
        }

        $candidate = $base . '-' . $i;
        $i++;
    }
}
