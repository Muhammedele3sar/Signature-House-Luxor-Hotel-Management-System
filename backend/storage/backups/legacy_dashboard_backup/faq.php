<?php
$pageTitle = 'FAQ';
include __DIR__ . '/admin-header.php';
require_permission('faq', 'view');

$defaultFaq = ['id' => 0, 'question' => '', 'answer' => '', 'status' => 'active', 'sort_order' => 0];

function faq_modal(array $row, string $modalId, string $title): void
{
    ?>
    <div class="admin-modal" id="<?= h($modalId); ?>">
        <div class="modal-panel">
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="save_faq">
                <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                <div class="modal-header"><div class="modal-title"><h2><?= h($title); ?></h2></div><button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                <div class="modal-body">
                    <div class="form-group"><label>Question</label><input name="question" value="<?= h($row['question']); ?>" required></div>
                    <div class="form-group"><label>Answer</label><textarea name="answer" required><?= h($row['answer']); ?></textarea></div>
                    <div class="form-grid"><div class="form-group"><label>Status</label><select name="status"><option value="active" <?= $row['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?= $row['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div><div class="form-group"><label>Sort</label><input type="number" name="sort_order" value="<?= h($row['sort_order']); ?>"></div></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn light" data-modal-close>Cancel</button><button class="btn">Save FAQ</button></div>
            </form>
        </div>
    </div>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_faq') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    require_permission('faq', $id > 0 ? 'edit' : 'add');
    $data = [trim((string) $_POST['question']), trim((string) $_POST['answer']), admin_status_value((string) $_POST['status'], ['active', 'inactive'], 'active'), (int) $_POST['sort_order']];
    if ($id > 0) {
        $pdo->prepare('UPDATE faqs SET question=?, answer=?, status=?, sort_order=? WHERE id=?')->execute([...$data, $id]);
    } else {
        $pdo->prepare('INSERT INTO faqs (question, answer, status, sort_order) VALUES (?,?,?,?)')->execute($data);
    }
    admin_flash('FAQ saved successfully.');
    admin_redirect('/dashboard/faq/');
}

if (isset($_GET['delete'])) {
    require_permission('faq', 'delete');
    $pdo->prepare('DELETE FROM faqs WHERE id = ?')->execute([(int) $_GET['delete']]);
    admin_flash('FAQ deleted successfully.');
    admin_redirect('/dashboard/faq/');
}

$rows = $pdo->query('SELECT * FROM faqs ORDER BY sort_order ASC, id DESC')->fetchAll();
?>
<div class="admin-card"><div class="admin-card-header"><div><h2>FAQ</h2></div><?php if (admin_can('faq', 'add')): ?><button class="btn" data-modal-open="#faqAddModal">Add FAQ</button><?php endif; ?></div><div class="table-wrap"><table><thead><tr><th>Question</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><span class="row-title"><?= h($row['question']); ?></span><span class="row-subtitle"><?= h(mb_substr(strip_tags($row['answer']), 0, 120)); ?></span></td><td><span class="badge <?= h($row['status']); ?>"><?= h($row['status']); ?></span></td><td><?= (int) $row['sort_order']; ?></td><td class="actions"><?php if (admin_can('faq', 'edit')): ?><button class="btn sm" data-modal-open="#faqEditModal<?= (int) $row['id']; ?>">Edit</button><?php endif; ?><?php if (admin_can('faq', 'delete')): ?><a class="btn sm red" data-confirm="Delete this FAQ?" href="/dashboard/faq/?delete=<?= (int) $row['id']; ?>">Delete</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php faq_modal($defaultFaq, 'faqAddModal', 'Add FAQ'); foreach ($rows as $row) { faq_modal(array_merge($defaultFaq, $row), 'faqEditModal' . (int) $row['id'], 'Edit FAQ'); } include __DIR__ . '/admin-footer.php'; ?>
