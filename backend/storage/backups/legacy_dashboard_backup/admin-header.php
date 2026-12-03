<?php

require_once __DIR__ . '/auth.php';

if (!ob_get_level()) {
    ob_start();
}

require_admin();

$activePage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$adminName = admin_user()['name'] ?? 'Admin';
$flashItems = admin_flashes();

$menuGroups = [
    'Overview' => [
        ['index.php', 'Dashboard', 'fa-solid fa-chart-line', 'dashboard'],
    ],
    'Property' => [
        ['apartments.php', 'Apartments', 'fa-solid fa-building', 'apartments'],
        ['services.php', 'Services', 'fa-solid fa-concierge-bell', 'services'],
        ['gallery.php', 'Gallery', 'fa-solid fa-images', 'gallery'],
        ['blog.php', 'Blog', 'fa-solid fa-newspaper', 'blog'],
        ['faq.php', 'FAQ', 'fa-solid fa-circle-question', 'faq'],
    ],
    'Reservations' => [
        ['bookings.php', 'Bookings', 'fa-solid fa-calendar-check', 'bookings'],
        ['calendar.php', 'Calendar', 'fa-regular fa-calendar-days', 'bookings'],
        ['messages.php', 'Messages', 'fa-solid fa-envelope-open-text', 'messages'],
    ],
    'System' => [
        ['users.php', 'Users', 'fa-solid fa-user-shield', 'users'],
        ['settings.php', 'Settings', 'fa-solid fa-gear', 'settings'],
        ['under-construction.php', 'Under Construction', 'fa-solid fa-person-digging', 'under_construction'],
    ],
];

function admin_menu_link(string $script): string
{
    return $script === 'index.php'
        ? '/dashboard/'
        : '/dashboard/' . substr($script, 0, -4) . '/';
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= h($pageTitle ?? 'Dashboard'); ?> | Signature House Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="icon" type="image/png" href="/assets/images/logo.png">
    <link rel="stylesheet" href="/dashboard/assets/admin.css?v=1.2.0">
    <link rel="stylesheet" href="/dashboard/assets/admin-theme.css?v=1.2.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/dashboard/tinymce/tinymce.min.js?v=1.2.0" referrerpolicy="origin"></script>
</head>
<body>
<div class="admin-shell">
    <header class="admin-topbar">
        <div class="admin-topbar-brand">
            <button type="button" class="mobile-menu-toggle" data-sidebar-toggle aria-label="Open navigation">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="topbar-brand-icon"><i class="fa-solid fa-building-columns"></i></div>
            <div>
                <strong>Signature House</strong>
                <small>Property Management</small>
            </div>
        </div>
        <div class="topbar-actions">
            <a class="admin-pill" href="/" target="_blank" rel="noopener">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> View website
            </a>
            <span class="admin-user"><i class="fa-solid fa-circle-user"></i> <?= h($adminName); ?></span>
            <a class="admin-logout" href="/dashboard/logout/" aria-label="Logout" title="Logout">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </header>

    <aside class="admin-sidebar" aria-label="Main navigation">
        <nav class="admin-nav">
            <?php foreach ($menuGroups as $groupName => $items): ?>
                <?php
                $visibleItems = array_filter(
                    $items,
                    static fn (array $item): bool => admin_can($item[3], 'view')
                );
                ?>
                <?php if ($visibleItems): ?>
                    <span class="admin-nav-group"><?= h($groupName); ?></span>
                    <?php foreach ($visibleItems as [$script, $label, $icon, $module]): ?>
                        <a href="<?= h(admin_menu_link($script)); ?>"
                           class="<?= $activePage === $script ? 'active' : ''; ?>"
                           <?= $activePage === $script ? 'aria-current="page"' : ''; ?>>
                            <i class="<?= h($icon); ?>"></i>
                            <span><?= h($label); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="sidebar-backdrop" data-sidebar-close></div>

    <main class="admin-main" id="mainContent">
        <div class="admin-page-heading">
            <div class="admin-page-heading-icon"><i class="fa-solid fa-layer-group"></i></div>
            <div>
                <p class="eyebrow">Signature House Luxor · Control Panel</p>
                <h1><?= h($pageTitle ?? 'Dashboard'); ?></h1>
            </div>
        </div>

        <?php foreach ($flashItems as $flash): ?>
            <div class="js-admin-flash"
                 data-type="<?= h($flash['type'] ?? 'success'); ?>"
                 data-message="<?= h($flash['message'] ?? ''); ?>"></div>
        <?php endforeach; ?>
