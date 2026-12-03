<?php
$pageTitle = 'Services';
include __DIR__ . '/admin-header.php';
require_permission('services', 'view');

$defaultService = [
    'id' => 0,
    'title' => '',
    'icon' => 'fa-solid fa-wifi',
    'description' => '',
    'is_featured' => 0,
    'status' => 'active',
    'sort_order' => 0,
];

function service_modal(array $row, string $modalId, string $title): void
{
    ?>
    <div class="admin-modal" id="<?= h($modalId); ?>">
        <div class="modal-panel">
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="save_service">
                <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                <div class="modal-header">
                    <div class="modal-title"><h2><?= h($title); ?></h2></div>
                    <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group"><label>Title</label><input name="title" value="<?= h($row['title']); ?>" required></div>
                        <div class="form-group"><label>Icon class</label><input name="icon" value="<?= h($row['icon']); ?>" placeholder="fa-solid fa-wifi"></div>
                    </div>
                    <div class="form-group"><label>Description</label><textarea name="description"><?= h($row['description']); ?></textarea></div>
                    <div class="form-grid-3">
                        <label class="check-item"><input type="checkbox" name="is_featured" value="1" <?= (int) $row['is_featured'] === 1 ? 'checked' : ''; ?>> Featured on home</label>
                        <div class="form-group"><label>Status</label><select name="status"><option value="active" <?= $row['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?= $row['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div>
                        <div class="form-group"><label>Sort</label><input type="number" name="sort_order" value="<?= h($row['sort_order']); ?>"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn light" data-modal-close>Cancel</button><button class="btn">Save service</button></div>
            </form>
        </div>
    </div>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_service') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    require_permission('services', $id > 0 ? 'edit' : 'add');

    $data = [
        trim((string) ($_POST['title'] ?? '')),
        trim((string) ($_POST['icon'] ?? 'fa-solid fa-circle-check')),
        trim((string) ($_POST['description'] ?? '')),
        isset($_POST['is_featured']) ? 1 : 0,
        admin_status_value((string) ($_POST['status'] ?? 'active'), ['active', 'inactive'], 'active'),
        (int) ($_POST['sort_order'] ?? 0),
    ];

    if ($data[0] === '') {
        admin_flash('Service title is required.', 'error');
        admin_redirect('/dashboard/services/');
    }

    if ($id > 0) {
        $pdo->prepare('UPDATE services SET title=?, icon=?, description=?, is_featured=?, status=?, sort_order=? WHERE id=?')->execute([...$data, $id]);
    } else {
        $pdo->prepare('INSERT INTO services (title, icon, description, is_featured, status, sort_order) VALUES (?,?,?,?,?,?)')->execute($data);
    }

    admin_flash('Service saved successfully.');
    admin_redirect('/dashboard/services/');
}

if (isset($_GET['delete'])) {
    require_permission('services', 'delete');
    $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int) $_GET['delete']]);
    admin_flash('Service deleted successfully.');
    admin_redirect('/dashboard/services/');
}

$rows = $pdo->query('SELECT * FROM services ORDER BY sort_order ASC, id DESC')->fetchAll();
?>
<div class="admin-card">
    <div class="admin-card-header">
        <div><h2>Apartment services</h2></div>
        <?php if (admin_can('services', 'add')): ?><button class="btn" data-modal-open="#serviceAddModal"><i class="fa-solid fa-plus"></i> Add Service</button><?php endif; ?>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Icon</th><th>Title</th><th>Featured</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><i class="<?= h($row['icon']); ?>" style="font-size:24px;color:var(--admin-primary)"></i></td><td><span class="row-title"><?= h($row['title']); ?></span><span class="row-subtitle"><?= h($row['description']); ?></span></td><td><?= (int) $row['is_featured'] === 1 ? 'Yes' : 'No'; ?></td><td><span class="badge <?= h($row['status']); ?>"><?= h($row['status']); ?></span></td><td><?= (int) $row['sort_order']; ?></td><td class="actions"><?php if (admin_can('services', 'edit')): ?><button class="btn sm" data-modal-open="#serviceEditModal<?= (int) $row['id']; ?>">Edit</button><?php endif; ?><?php if (admin_can('services', 'delete')): ?><a class="btn sm red" data-confirm="Delete this service?" href="/dashboard/services/?delete=<?= (int) $row['id']; ?>">Delete</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php
service_modal($defaultService, 'serviceAddModal', 'Add service');
foreach ($rows as $row) {
    service_modal(array_merge($defaultService, $row), 'serviceEditModal' . (int) $row['id'], 'Edit service');
}
include __DIR__ . '/admin-footer.php';
