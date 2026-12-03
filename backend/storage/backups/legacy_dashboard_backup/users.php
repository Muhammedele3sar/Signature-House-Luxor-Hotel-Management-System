<?php
$pageTitle = 'Admin Users';
include __DIR__ . '/admin-header.php';
require_permission('users', 'view');

$modules = ['apartments', 'services', 'gallery', 'blog', 'faq', 'bookings', 'messages', 'users', 'settings', 'under_construction'];
$actions = ['view', 'add', 'edit', 'delete'];
$defaultUser = ['id' => 0, 'name' => '', 'email' => '', 'role' => 'editor', 'permissions' => '{}', 'status' => 'active'];

function user_modal(array $row, array $modules, array $actions, string $modalId, string $title): void
{
    $permissions = json_decode($row['permissions'] ?: '{}', true) ?: [];
    ?>
    <div class="admin-modal" id="<?= h($modalId); ?>">
        <div class="modal-panel">
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="save_user">
                <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                <div class="modal-header"><div class="modal-title"><h2><?= h($title); ?></h2></div><button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                <div class="modal-body">
                    <fieldset>
                        <legend>User information</legend>
                        <div class="form-grid-3">
                            <div class="form-group"><label>Name</label><input name="name" value="<?= h($row['name']); ?>" required></div>
                            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= h($row['email']); ?>" required></div>
                            <div class="form-group"><label>Password <?= (int) $row['id'] > 0 ? '(leave empty to keep current)' : ''; ?></label><input type="password" name="password" <?= (int) $row['id'] > 0 ? '' : 'required'; ?>></div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group"><label>Role</label><select name="role"><option value="editor" <?= $row['role'] === 'editor' ? 'selected' : ''; ?>>Editor</option><option value="super_admin" <?= $row['role'] === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option></select></div>
                            <div class="form-group"><label>Status</label><select name="status"><option value="active" <?= $row['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?= $row['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Permissions</legend>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Module</th><?php foreach ($actions as $action): ?><th><?= h(ucfirst($action)); ?></th><?php endforeach; ?></tr></thead>
                                <tbody>
                                    <?php foreach ($modules as $module): ?>
                                        <tr>
                                            <td><strong><?= h(ucfirst($module)); ?></strong></td>
                                            <?php foreach ($actions as $action): ?>
                                                <td><input type="checkbox" name="perm[<?= h($module); ?>][<?= h($action); ?>]" value="1" <?= !empty($permissions[$module][$action]) ? 'checked' : ''; ?>></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </fieldset>
                </div>
                <div class="modal-footer"><button type="button" class="btn light" data-modal-close>Cancel</button><button class="btn">Save user</button></div>
            </form>
        </div>
    </div>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_user') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    require_permission('users', $id > 0 ? 'edit' : 'add');

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);

    if ($name === '' || !$email) {
        admin_flash('Valid name and email are required.', 'error');
        admin_redirect('/dashboard/users/');
    }

    $oldHash = '';

    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT password_hash, role FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        $oldHash = $old['password_hash'] ?? '';
    }

    $password = (string) ($_POST['password'] ?? '');

    if ($id === 0 && $password === '') {
        admin_flash('Password is required for new users.', 'error');
        admin_redirect('/dashboard/users/');
    }

    $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : $oldHash;
    $role = admin_status_value((string) ($_POST['role'] ?? 'editor'), ['super_admin', 'editor'], 'editor');
    $status = admin_status_value((string) ($_POST['status'] ?? 'active'), ['active', 'inactive'], 'active');
    $perms = [];

    foreach ($modules as $module) {
        foreach ($actions as $action) {
            if (!empty($_POST['perm'][$module][$action])) {
                $perms[$module][$action] = 1;
            }
        }
    }

    $data = [$name, $email, $hash, $role, json_encode($perms), $status];

    if ($id > 0) {
        $pdo->prepare('UPDATE admin_users SET name=?, email=?, password_hash=?, role=?, permissions=?, status=? WHERE id=?')->execute([...$data, $id]);
    } else {
        $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role, permissions, status, created_at) VALUES (?,?,?,?,?,?,NOW())')->execute($data);
    }

    admin_flash('Admin user saved successfully.');
    admin_redirect('/dashboard/users/');
}

if (isset($_GET['delete'])) {
    require_permission('users', 'delete');
    $id = (int) $_GET['delete'];

    if ($id === (int) (admin_user()['id'] ?? 0)) {
        admin_flash('You cannot delete your own account.', 'error');
        admin_redirect('/dashboard/users/');
    }

    $pdo->prepare('DELETE FROM admin_users WHERE id = ? AND role <> "super_admin"')->execute([$id]);
    admin_flash('Admin user deleted successfully.');
    admin_redirect('/dashboard/users/');
}

$rows = $pdo->query('SELECT * FROM admin_users ORDER BY id DESC')->fetchAll();
?>
<div class="admin-card"><div class="admin-card-header"><div><h2>Admin users</h2></div><?php if (admin_can('users', 'add')): ?><button class="btn" data-modal-open="#userAddModal">Add User</button><?php endif; ?></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><span class="row-title"><?= h($row['name']); ?></span></td><td><?= h($row['email']); ?></td><td><?= h($row['role']); ?></td><td><span class="badge <?= h($row['status']); ?>"><?= h($row['status']); ?></span></td><td><?= h($row['last_login_at'] ?? ''); ?></td><td class="actions"><?php if (admin_can('users', 'edit')): ?><button class="btn sm" data-modal-open="#userEditModal<?= (int) $row['id']; ?>">Edit</button><?php endif; ?><?php if (admin_can('users', 'delete') && $row['role'] !== 'super_admin'): ?><a class="btn sm red" data-confirm="Delete this user?" href="/dashboard/users/?delete=<?= (int) $row['id']; ?>">Delete</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php user_modal($defaultUser, $modules, $actions, 'userAddModal', 'Add admin user'); foreach ($rows as $row) { user_modal(array_merge($defaultUser, $row), $modules, $actions, 'userEditModal' . (int) $row['id'], 'Edit admin user'); } include __DIR__ . '/admin-footer.php'; ?>
