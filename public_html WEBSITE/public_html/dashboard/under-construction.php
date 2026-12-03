<?php

$pageTitle = 'Under Construction';

include __DIR__ . '/admin-header.php';
require_permission('under_construction', 'view');

$fields = [
    'under_construction_browser_title' => [
        'label' => 'Browser Title',
        'default' => 'Under Construction | Coming Soon',
        'type' => 'text',
        'max' => 160,
    ],
    'under_construction_badge' => [
        'label' => 'Top Badge',
        'default' => 'Under Construction',
        'type' => 'text',
        'max' => 100,
    ],
    'under_construction_heading' => [
        'label' => 'Main Heading',
        'default' => 'Something Remarkable Is in the Works',
        'type' => 'text',
        'max' => 255,
    ],
    'under_construction_description' => [
        'label' => 'Description',
        'default' => "We are refining our digital presence to serve you better. We'll be live very soon. In the meantime, feel free to reach out to us directly.",
        'type' => 'textarea',
        'max' => 3000,
    ],
    'under_construction_contact_label' => [
        'label' => 'Contact Label',
        'default' => 'Need immediate assistance?',
        'type' => 'text',
        'max' => 160,
    ],
    'under_construction_phone' => [
        'label' => 'Contact Phone',
        'default' => '+20 100 003 1200',
        'type' => 'text',
        'max' => 40,
    ],
    'under_construction_footer' => [
        'label' => 'Footer Text',
        'default' => '© 2026 All Rights Reserved.',
        'type' => 'text',
        'max' => 255,
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('under_construction', 'edit');
    check_csrf();

    $enabled = ($_POST['under_construction_enabled'] ?? '0') === '1' ? '1' : '0';
    $values = ['under_construction_enabled' => $enabled];
    $errors = [];

    foreach ($fields as $key => $definition) {
        $submitted = $_POST[$key] ?? null;

        if (!is_string($submitted)) {
            $errors[] = $definition['label'] . ' must be a text value.';
            continue;
        }

        $submitted = trim($submitted);

        if ($submitted === '' || mb_strlen($submitted, 'UTF-8') > $definition['max']) {
            $errors[] = 'Please enter a valid ' . $definition['label'] . '.';
            continue;
        }

        if ($key === 'under_construction_phone'
            && !preg_match('/^\+?[0-9 ()\-]{6,40}$/', $submitted)) {
            $errors[] = 'Enter a valid telephone number.';
            continue;
        }

        $values[$key] = $submitted;
    }

    if ($errors !== []) {
        admin_flash(implode(' ', $errors), 'error');
        admin_redirect('/dashboard/under-construction/');
    }

    try {
        $pdo->beginTransaction();

        $save = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        foreach ($values as $key => $value) {
            $save->execute([$key, $value]);
        }

        $pdo->commit();
        admin_flash('Under Construction settings saved successfully.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Unable to update maintenance settings: ' . $exception->getMessage());
        admin_flash('Unable to save the settings. Please try again.', 'error');
    }

    admin_redirect('/dashboard/under-construction/');
}

$isEnabled = setting('under_construction_enabled', '0') === '1';
$canEdit = admin_can('under_construction', 'edit');
?>

<form class="card settings-form" method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()); ?>">

    <div class="admin-card-header clean-header">
        <div>
            <h2>Website maintenance</h2>
            <p class="row-subtitle">
                When enabled, visitors see the supplied Under Construction design.
                Logged-in administrators continue to see the live site with a warning banner.
            </p>
        </div>

        <?php if ($canEdit): ?>
            <button class="btn" type="submit">
                <i class="fa-solid fa-floppy-disk"></i>
                Save Settings
            </button>
        <?php endif; ?>
    </div>

    <div class="form-grid">
        <div class="form-group">
            <label for="under-construction-status">Under Construction Mode</label>
            <select
                id="under-construction-status"
                name="under_construction_enabled"
                <?= $canEdit ? '' : 'disabled'; ?>
            >
                <option value="0" <?= !$isEnabled ? 'selected' : ''; ?>>Disabled — Website is public</option>
                <option value="1" <?= $isEnabled ? 'selected' : ''; ?>>Enabled — Visitors see maintenance page</option>
            </select>
        </div>

        <?php foreach ($fields as $key => $definition): ?>
            <div class="form-group">
                <label for="<?= h($key); ?>"><?= h($definition['label']); ?></label>

                <?php if ($definition['type'] === 'textarea'): ?>
                    <textarea
                        id="<?= h($key); ?>"
                        name="<?= h($key); ?>"
                        maxlength="<?= (int) $definition['max']; ?>"
                        rows="4"
                        required
                        <?= $canEdit ? '' : 'disabled'; ?>
                    ><?= h(setting($key, $definition['default'])); ?></textarea>
                <?php else: ?>
                    <input
                        id="<?= h($key); ?>"
                        type="text"
                        name="<?= h($key); ?>"
                        value="<?= h(setting($key, $definition['default'])); ?>"
                        maxlength="<?= (int) $definition['max']; ?>"
                        required
                        <?= $canEdit ? '' : 'disabled'; ?>
                    >
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($canEdit): ?>
        <div class="settings-actions">
            <button class="btn" type="submit">
                <i class="fa-solid fa-floppy-disk"></i>
                Save Settings
            </button>
        </div>
    <?php endif; ?>
</form>

<?php include __DIR__ . '/admin-footer.php'; ?>
