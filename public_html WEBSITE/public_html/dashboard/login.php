<?php
require_once __DIR__ . '/auth.php';

if (admin_user()) {
    header('Location: /dashboard/');
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_turnstile('login')) {
        $error = 'Security verification failed.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM login_attempts WHERE ip_address = ? LIMIT 1');
        $stmt->execute([$ip]);
        $attempt = $stmt->fetch();

        if ($attempt && $attempt['blocked_until'] && strtotime($attempt['blocked_until']) > time()) {
            $error = 'This IP is temporarily blocked. Please try again later.';
        } else {
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE email = ? AND status = "active" LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ?')->execute([$ip]);
                session_regenerate_id(true);

                $_SESSION['admin_user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'permissions' => json_decode($user['permissions'] ?: '{}', true) ?: [],
                ];

                $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);
                admin_flash('Welcome back, ' . $user['name'] . '.');
                header('Location: /dashboard/');
                exit;
            }

            $count = (int) ($attempt['attempts'] ?? 0) + 1;
            $maxAttempts = max(3, (int) setting('login_max_attempts', '5'));
            $blockMinutes = max(5, (int) setting('login_block_minutes', '30'));
            $blockedUntil = $count >= $maxAttempts ? date('Y-m-d H:i:s', time() + ($blockMinutes * 60)) : null;

            $pdo->prepare(
                'INSERT INTO login_attempts (ip_address, attempts, blocked_until, last_attempt_at)
                 VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), blocked_until = VALUES(blocked_until), last_attempt_at = NOW()'
            )->execute([$ip, $count, $blockedUntil]);

            $error = $blockedUntil ? 'Too many attempts. Your IP is blocked temporarily.' : 'Invalid email or password.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login - Signature House Luxor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="shortcut icon" type="image/png" href="/assets/images/logo.png">
    <link rel="apple-touch-icon" href="/assets/images/logo.png">
    <link rel="stylesheet" href="/dashboard/assets/admin.css?v=1.2.0"
    <link rel="stylesheet" href="/dashboard/assets/admin-theme.css?v=1.2.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if (setting('turnstile_login_enabled', '0') === '1') : ?>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?language=en" async defer></script>
    <?php endif; ?>
<style>
/* Admin sidebar logo transparent + white text */
.admin-sidebar .admin-brand,
.admin-sidebar .brand-card,
.admin-sidebar .sidebar-brand {
    background: transparent !important;
    border: 1px solid rgba(255, 255, 255, 0.18) !important;
    box-shadow: none !important;
}

/* Logo image box */
.admin-sidebar .admin-brand img,
.admin-sidebar .brand-card img,
.admin-sidebar .sidebar-brand img {
    background: transparent !important;
    border-radius: 14px !important;
    box-shadow: none !important;
}

/* Logo title text */
.admin-sidebar .admin-brand strong,
.admin-sidebar .brand-card strong,
.admin-sidebar .sidebar-brand strong,
.admin-sidebar .brand-text {
    color: #ffffff !important;
}

/* Logo small text */
.admin-sidebar .admin-brand small,
.admin-sidebar .brand-card small,
.admin-sidebar .sidebar-brand small {
    color: rgba(255, 255, 255, 0.78) !important;
}

/* If logo has icon */
.admin-sidebar .admin-brand i,
.admin-sidebar .brand-card i,
.admin-sidebar .sidebar-brand i {
    color: #ffffff !important;
}
</style>
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-visual">
            <span class="brand-logo"><img src="/assets/images/logo.png" alt="Signature House"></span>
            <h1>Welcome back</h1>
            <p>Sign in to manage apartments, bookings, articles, gallery, SEO settings and users.</p>
        </div>

        <form method="post" class="login-form" autocomplete="off">
            <h2 style="font-size: 25px;">Admin Login Signature House Luxor</h2>
            <p class="row-subtitle">Protected by IP blocking, CSRF session security and Turnstile verification.</p>

            <?php if ($error): ?>
                <div class="js-login-error" data-message="<?= h($error); ?>"></div>
            <?php endif; ?>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required autofocus>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <?= render_turnstile('login'); ?>

            <button class="btn" style="width:100%; margin-top:14px;"><i class="fa-solid fa-lock"></i> Login</button>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var errorBox = document.querySelector('.js-login-error');
        if (errorBox && typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: errorBox.dataset.message,
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
        }
    });
    </script>
</body>
</html>
