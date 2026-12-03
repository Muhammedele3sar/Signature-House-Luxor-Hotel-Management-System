<?php
$pageTitle = 'Blog';
include __DIR__ . '/admin-header.php';
require_permission('blog', 'view');

$defaultPost = [
    'id' => 0,
    'title' => '',
    'slug' => '',
    'excerpt' => '',
    'content' => '',
    'image' => '',
    'status' => 'published',
    'seo_title' => '',
    'seo_description' => '',
    'seo_keywords' => '',
];

function blog_form_modal(array $row, string $modalId, string $title): void
{
    $id = (int) ($row['id'] ?? 0);
    $imageField = 'post_image_' . $modalId;
    ?>
    <div class="admin-modal" id="<?= h($modalId); ?>" aria-hidden="true">
        <div class="modal-panel">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="save_post">
                <input type="hidden" name="id" value="<?= $id; ?>">

                <div class="modal-header">
                    <div class="modal-title">
                        <h2><?= h($title); ?></h2>
                    </div>
                    <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="modal-body">
                    <fieldset>
                        <legend>Article details</legend>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Title</label>
                                <input name="title" value="<?= h($row['title']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Slug</label>
                                <input name="slug" value="<?= h($row['slug']); ?>" placeholder="auto-generated if empty">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Excerpt</label>
                            <textarea name="excerpt" placeholder="Short description shown on article cards."><?= h($row['excerpt']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Content</label>
                            <textarea class="js-wysiwyg" name="content"><?= h($row['content']); ?></textarea>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Featured image</legend>
                        <div class="image-picker <?= normalize_upload_path($row['image']) !== '' ? 'has-image' : ''; ?>">
                            <img src="<?= admin_image_src($row['image']); ?>" data-preview-for="<?= h($imageField); ?>" alt="Post image">
                            <input type="hidden" id="<?= h($imageField); ?>" name="image" value="<?= h($row['image']); ?>" onchange="refreshImagePreview('<?= h($imageField); ?>')">
                            <div class="image-actions">
                                <button type="button" class="image-action image-edit" onclick="openFM('<?= h($imageField); ?>', false)" title="Choose image"><i class="fa-solid fa-pen"></i></button>
                                <button type="button" class="image-action image-remove" onclick="clearImageField('<?= h($imageField); ?>')" title="Remove image"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Status and SEO</legend>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="published" <?= $row['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
                                    <option value="draft" <?= $row['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>SEO title</label>
                                <input name="seo_title" value="<?= h($row['seo_title']); ?>">
                            </div>
                        </div>
                        <div class="form-group"><label>SEO description</label><textarea name="seo_description"><?= h($row['seo_description']); ?></textarea></div>
                        <div class="form-group"><label>SEO keywords</label><input name="seo_keywords" value="<?= h($row['seo_keywords']); ?>"></div>
                    </fieldset>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn light" data-modal-close>Cancel</button>
                    <button class="btn"><i class="fa-solid fa-floppy-disk"></i> Save post</button>
                </div>
            </form>
        </div>
    </div>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (($_POST['action'] ?? '') === 'save_post') {
        $id = (int) ($_POST['id'] ?? 0);
        require_permission('blog', $id > 0 ? 'edit' : 'add');

        $title = trim((string) ($_POST['title'] ?? ''));

        if ($title === '') {
            admin_flash('Post title is required.', 'error');
            admin_redirect('/dashboard/blog/');
        }

        $old = $defaultPost;

        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $old = $stmt->fetch() ?: $defaultPost;
        }

        $slug = ensure_unique_slug(
            $pdo,
            'blog_posts',
            slugify($_POST['slug'] !== '' ? (string) $_POST['slug'] : $title),
            $id
        );

        $image = normalize_upload_path($_POST['image'] ?? $old['image']);
        $image = upload_image('image_file', 'blog', $image) ?: $image;

        $data = [
            $title,
            $slug,
            trim((string) ($_POST['excerpt'] ?? '')),
            (string) ($_POST['content'] ?? ''),
            $image,
            admin_status_value((string) ($_POST['status'] ?? 'published'), ['published', 'draft'], 'published'),
            trim((string) ($_POST['seo_title'] ?? '')),
            trim((string) ($_POST['seo_description'] ?? '')),
            trim((string) ($_POST['seo_keywords'] ?? '')),
        ];

        if ($id > 0) {
            $pdo->prepare(
                'UPDATE blog_posts SET title=?, slug=?, excerpt=?, content=?, image=?, status=?, seo_title=?, seo_description=?, seo_keywords=? WHERE id=?'
            )->execute([...$data, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO blog_posts (title, slug, excerpt, content, image, status, seo_title, seo_description, seo_keywords, published_at, created_at)
                 VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())'
            )->execute($data);
        }

        admin_flash('Post saved successfully.');
        admin_redirect('/dashboard/blog/');
    }
}

if (isset($_GET['delete'])) {
    require_permission('blog', 'delete');
    $pdo->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([(int) $_GET['delete']]);
    admin_flash('Post deleted successfully.');
    admin_redirect('/dashboard/blog/');
}

$rows = $pdo->query('SELECT * FROM blog_posts ORDER BY id DESC')->fetchAll();
?>

<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h2>Blog articles</h2>
        </div>
        <?php if (admin_can('blog', 'add')): ?>
            <button class="btn" data-modal-open="#blogAddModal"><i class="fa-solid fa-plus"></i> Add Post</button>
        <?php endif; ?>
    </div>

    <?php if ($rows): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Article</th>
                        <th>Status</th>
                        <th>Published</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><img class="thumb" src="<?= admin_image_src($row['image']); ?>" alt="<?= h($row['title']); ?>"></td>
                            <td>
                                <span class="row-title"><?= h($row['title']); ?></span>
                                <span class="row-subtitle">/blog/<?= h($row['slug']); ?>/</span>
                            </td>
                            <td><span class="badge <?= h($row['status']); ?>"><?= h($row['status']); ?></span></td>
                            <td><?= h($row['published_at'] ?? ''); ?></td>
                            <td class="actions">
                                <?php if (admin_can('blog', 'edit')): ?>
                                    <button class="btn sm" data-modal-open="#blogEditModal<?= (int) $row['id']; ?>"><i class="fa-solid fa-pen"></i> Edit</button>
                                <?php endif; ?>
                                <?php if (admin_can('blog', 'delete')): ?>
                                    <a class="btn sm red" data-confirm="Delete this post?" href="/dashboard/blog/?delete=<?= (int) $row['id']; ?>"><i class="fa-solid fa-trash"></i> Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="admin-empty">
            <i class="fa-solid fa-newspaper"></i>
            <h2>No posts yet</h2>
            <p>Create your first article from the add button.</p>
        </div>
    <?php endif; ?>
</div>

<?php
blog_form_modal($defaultPost, 'blogAddModal', 'Add new post');

foreach ($rows as $row) {
    blog_form_modal(array_merge($defaultPost, $row), 'blogEditModal' . (int) $row['id'], 'Edit post');
}

include __DIR__ . '/admin-footer.php';
