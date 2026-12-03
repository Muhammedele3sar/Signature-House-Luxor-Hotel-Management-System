<?php
$pageTitle = 'Settings';

include __DIR__ . '/admin-header.php';

require_permission('settings', 'view');

$keys = [
    'site_name',
    'site_email',
    'site_phone',
    'site_whatsapp',
    'site_address',
    'site_footer_about',
    'site_seo_title',
    'site_seo_description',
    'site_seo_keywords',
    'primary_color',
    'secondary_color',
    'accent_color',
    'body_font',
    'heading_font',
    'h1_size',
    'h2_size',
    'h3_size',
    'p_size',
    'social_facebook',
    'social_instagram',
    'social_twitter',
    'social_youtube',
    'social_linkedin',

    /*
     * New Social Media Fields
     */
    'social_tiktok',
    'social_tripadvisor',
    'social_booking',
    'social_google_maps',
    'social_pinterest',
    'social_snapchat',
    'social_telegram',

    'turnstile_site_key',
    'turnstile_secret_key',
    'turnstile_login_enabled',
    'turnstile_contact_enabled',
    'turnstile_booking_enabled',
    'sticky_header_enabled',
    'login_max_attempts',
    'login_block_minutes',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('settings', 'edit');

    check_csrf();

    $postedSettings = $_POST['settings'] ?? [];

    $save = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($keys as $key) {
        $save->execute([
            $key,
            trim((string) ($postedSettings[$key] ?? '')),
        ]);
    }

    admin_flash('Settings saved successfully.');
    admin_redirect('/dashboard/settings/');
}
?>

<form class="card settings-form" method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">

    <div class="admin-card-header clean-header">
        <div>
            <h2>Website settings</h2>
        </div>

        <button class="btn" type="submit">
            <i class="fa-solid fa-floppy-disk"></i>
            Save Settings
        </button>
    </div>

    <div class="form-grid">
        <?php foreach ($keys as $key): ?>
            <div class="form-group">
                <label><?= h(str_replace('_', ' ', ucwords($key, '_'))); ?></label>

                <?php if (str_contains($key, 'description') || str_contains($key, 'about')): ?>
                    <textarea name="settings[<?= h($key); ?>]"><?= h(setting($key)); ?></textarea>
                <?php else: ?>
                    <input name="settings[<?= h($key); ?>]" value="<?= h(setting($key)); ?>">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="settings-actions">
        <button class="btn" type="submit">
            <i class="fa-solid fa-floppy-disk"></i>
            Save Settings
        </button>
    </div>
</form>

<?php include __DIR__ . '/admin-footer.php'; ?>