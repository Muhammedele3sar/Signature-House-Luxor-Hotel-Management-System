<?php if (function_exists('maintenance_preview_enabled') && maintenance_preview_enabled()): ?>
    <div
        role="status"
        aria-live="polite"
        style="position:fixed;bottom:18px;right:18px;z-index:2147483000;max-width:min(460px,calc(100vw - 36px));padding:15px 18px;border-radius:14px;background:#9f2437;color:#fff;box-shadow:0 12px 36px rgba(0,0,0,.24);font:600 14px/1.6 Arial,sans-serif;"
    >
        <strong>Under Construction is active.</strong>
        The public sees the maintenance page; you can see the live site as an administrator.
        <a href="<?= h(url('dashboard/under-construction/')); ?>" style="color:#fff;text-decoration:underline;white-space:nowrap;">Manage mode</a>
    </div>
<?php endif; ?>
