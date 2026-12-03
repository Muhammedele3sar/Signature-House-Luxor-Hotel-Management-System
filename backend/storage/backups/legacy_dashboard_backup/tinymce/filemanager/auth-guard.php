<?php

declare(strict_types=1);

/**
 * Shared access control for Responsive Filemanager PHP entry points.
 * A file-manager verification token or a direct URL is never sufficient.
 */
require_once __DIR__ . '/../../auth.php';

$user = admin_user();
$userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;

if ($userId < 1) {
    http_response_code(403);
    header('Cache-Control: no-store, private');
    exit('Access denied. Please sign in to the dashboard.');
}

$checkUser = $pdo->prepare(
    "SELECT id FROM admin_users WHERE id = ? AND status = 'active' LIMIT 1"
);
$checkUser->execute([$userId]);

if (!$checkUser->fetchColumn()) {
    unset($_SESSION['admin_user']);
    http_response_code(403);
    header('Cache-Control: no-store, private');
    exit('Access denied. Your administrator session is no longer valid.');
}

header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: frame-ancestors 'self'");
