<?php

declare(strict_types=1);

/**
 * Maintenance controls apply to public PHP pages only. Dashboard scripts must
 * remain available so the site can be re-enabled by administrators.
 */
function maintenance_preview_enabled(): bool
{
    return !empty($GLOBALS['signature_house_maintenance_preview']);
}

function maintenance_check_access(): void
{
    global $pdo;

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

    if (preg_match('#(?:^|/)dashboard/#i', $script) === 1) {
        return;
    }

    if (setting('under_construction_enabled', '0') !== '1') {
        return;
    }

    header('Cache-Control: private, no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    // Use exactly the same PHP session name as the existing dashboard login.
    if (session_status() === PHP_SESSION_NONE) {
        session_name(ADMIN_SESSION_NAME);
        session_start();
    }

    $admin = $_SESSION['admin_user'] ?? null;
    $adminId = is_array($admin) ? (int) ($admin['id'] ?? 0) : 0;

    if ($adminId > 0) {
        $userQuery = $pdo->prepare(
            "SELECT id FROM admin_users WHERE id = ? AND status = 'active' LIMIT 1"
        );
        $userQuery->execute([$adminId]);

        if ($userQuery->fetchColumn()) {
            $GLOBALS['signature_house_maintenance_preview'] = true;
            session_write_close();
            return;
        }
    }

    session_write_close();

    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 3600');
    header('X-Robots-Tag: noindex, nofollow');

    require __DIR__ . '/under-construction-template.php';
    exit;
}
