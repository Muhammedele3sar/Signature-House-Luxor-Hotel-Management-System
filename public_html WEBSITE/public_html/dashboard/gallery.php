<?php
$pageTitle = 'Gallery';
include __DIR__ . '/admin-header.php';
require_permission('gallery', 'view');

$defaultImage = ['id' => 0, 'title' => '', 'image' => '', 'status' => 'active', 'sort_order' => 0];

function gallery_modal(array $row, string $modalId, string $title): void
{
    $field = 'gallery_image_' . $modalId;
    ?>
    <div class="admin-modal" id="<?= h($modalId); ?>">
        <div class="modal-panel">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="save_gallery">
                <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                <div class="modal-header"><div class="modal-title"><h2><?= h($title); ?></h2></div><button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                <div class="modal-body">
                    <fieldset><legend>Image</legend><div class="image-picker <?= normalize_upload_path($row['image']) !== '' ? 'has-image' : ''; ?>"><img src="<?= admin_image_src($row['image']); ?>" data-preview-for="<?= h($field); ?>" alt="Gallery image"><input type="hidden" id="<?= h($field); ?>" name="image" value="<?= h($row['image']); ?>" onchange="refreshImagePreview('<?= h($field); ?>')"><div class="image-actions"><button type="button" class="image-action image-edit" onclick="openFM('<?= h($field); ?>', false)"><i class="fa-solid fa-pen"></i></button><button type="button" class="image-action image-remove" onclick="clearImageField('<?= h($field); ?>')"><i class="fa-solid fa-xmark"></i></button></div></div></fieldset>
                    <div class="form-grid-3"><div class="form-group"><label>Title</label><input name="title" value="<?= h($row['title']); ?>"></div><div class="form-group"><label>Status</label><select name="status"><option value="active" <?= $row['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?= $row['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div><div class="form-group"><label>Sort</label><input type="number" name="sort_order" value="<?= h($row['sort_order']); ?>"></div></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn light" data-modal-close>Cancel</button><button class="btn">Save image</button></div>
            </form>
        </div>
    </div>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_gallery') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    require_permission('gallery', $id > 0 ? 'edit' : 'add');

    $oldImage = '';
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT image FROM gallery WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $oldImage = (string) $stmt->fetchColumn();
    }

    $image = normalize_upload_path($_POST['image'] ?? $oldImage);
    $image = upload_image('image_file', 'gallery', $image) ?: $image;

    if ($image === '') {
        admin_flash('Please choose an image.', 'error');
        admin_redirect('/dashboard/gallery/');
    }

    $data = [trim((string) ($_POST['title'] ?? '')), $image, admin_status_value((string) ($_POST['status'] ?? 'active'), ['active', 'inactive'], 'active'), (int) ($_POST['sort_order'] ?? 0)];

    if ($id > 0) {
        $pdo->prepare('UPDATE gallery SET title=?, image=?, status=?, sort_order=? WHERE id=?')->execute([...$data, $id]);
    } else {
        $pdo->prepare('INSERT INTO gallery (title, image, status, sort_order, created_at) VALUES (?,?,?,?,NOW())')->execute($data);
    }

    admin_flash('Gallery image saved successfully.');
    admin_redirect('/dashboard/gallery/');
}

if (isset($_GET['delete'])) {
    require_permission('gallery', 'delete');
    $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([(int) $_GET['delete']]);
    admin_flash('Gallery image deleted successfully.');
    admin_redirect('/dashboard/gallery/');
}

$rows = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id DESC')->fetchAll();
?>
<div class="admin-card"><div class="admin-card-header"><div><h2>Photo gallery</h2></div><?php if (admin_can('gallery', 'add')): ?><button class="btn" data-modal-open="#galleryAddModal">Add Image</button><?php endif; ?></div><div class="table-wrap"><table><thead><tr><th>Image</th><th>Title</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><img class="thumb" src="<?= admin_image_src($row['image']); ?>" alt="<?= h($row['title']); ?>"></td><td><span class="row-title"><?= h($row['title']); ?></span></td><td><span class="badge <?= h($row['status']); ?>"><?= h($row['status']); ?></span></td><td><?= (int) $row['sort_order']; ?></td><td class="actions"><?php if (admin_can('gallery', 'edit')): ?><button class="btn sm" data-modal-open="#galleryEditModal<?= (int) $row['id']; ?>">Edit</button><?php endif; ?><?php if (admin_can('gallery', 'delete')): ?><a class="btn sm red" data-confirm="Delete this image?" href="/dashboard/gallery/?delete=<?= (int) $row['id']; ?>">Delete</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php gallery_modal($defaultImage, 'galleryAddModal', 'Add gallery image'); foreach ($rows as $row) { gallery_modal(array_merge($defaultImage, $row), 'galleryEditModal' . (int) $row['id'], 'Edit gallery image'); } include __DIR__ . '/admin-footer.php'; ?>
