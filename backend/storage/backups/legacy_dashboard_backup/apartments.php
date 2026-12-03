<?php
$pageTitle = 'Apartments';
include __DIR__ . '/admin-header.php';
require_permission('apartments', 'view');

$defaultApartment = [
    'id' => 0,
    'title' => '',
    'slug' => '',
    'short_description' => '',
    'description' => '',
    'main_image' => '',
    'size_text' => '80 m²',
    'max_adults' => 2,
    'max_children' => 0,
    'max_infants' => 0,
    'base_adults' => 2,
    'price_per_night' => 0,
    'extra_adult_price' => 0,
    'child_price' => 0,
    'infant_price' => 0,
    'show_price' => 1,
    'status' => 'active',
    'sort_order' => 0,
    'seo_title' => '',
    'seo_description' => '',
    'seo_keywords' => '',
];

function save_apartment_gallery(PDO $pdo, int $apartmentId): void
{
    $images = $_POST['gallery_images'] ?? [];
    $titles = $_POST['gallery_titles'] ?? [];
    $sorts = $_POST['gallery_sort'] ?? [];

    $pdo->prepare('DELETE FROM apartment_images WHERE apartment_id = ?')->execute([$apartmentId]);

    $insert = $pdo->prepare(
        'INSERT INTO apartment_images (apartment_id, image, title, sort_order) VALUES (?, ?, ?, ?)'
    );

    foreach ($images as $index => $image) {
        $image = normalize_upload_path($image);

        if ($image === '') {
            continue;
        }

        $insert->execute([
            $apartmentId,
            $image,
            trim((string) ($titles[$index] ?? '')),
            (int) ($sorts[$index] ?? 0),
        ]);
    }
}

function apartment_form_modal(array $row, array $services, array $selectedServices, array $galleryRows, string $modalId, string $title): void
{
    $id = (int) ($row['id'] ?? 0);
    ?>
    <div class="admin-modal" id="<?= h($modalId); ?>" aria-hidden="true">
        <div class="modal-panel">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="save_apartment">
                <input type="hidden" name="id" value="<?= $id; ?>">

                <div class="modal-header">
                    <div class="modal-title">
                        <h2><?= h($title); ?></h2>
                    </div>
                    <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="modal-body">
                    <fieldset>
                        <legend>Basic details</legend>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Apartment title</label>
                                <input name="title" value="<?= h($row['title']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Slug</label>
                                <input name="slug" value="<?= h($row['slug']); ?>" placeholder="auto-generated if empty">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Short description</label>
                            <textarea name="short_description" placeholder="A short text shown on apartment cards."><?= h($row['short_description']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Full content</label>
                            <textarea class="js-wysiwyg" name="description"><?= h($row['description']); ?></textarea>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Main image</legend>
                        <?php $mainField = 'main_image_' . $modalId; ?>
                        <div class="image-picker <?= normalize_upload_path($row['main_image']) !== '' ? 'has-image' : ''; ?>">
                            <img src="<?= admin_image_src($row['main_image']); ?>" data-preview-for="<?= h($mainField); ?>" alt="Main image">
                            <input type="hidden" id="<?= h($mainField); ?>" name="main_image" value="<?= h($row['main_image']); ?>" onchange="refreshImagePreview('<?= h($mainField); ?>')">
                            <div class="image-actions">
                                <button type="button" class="image-action image-edit" onclick="openFM('<?= h($mainField); ?>', false)" title="Choose image"><i class="fa-solid fa-pen"></i></button>
                                <button type="button" class="image-action image-remove" onclick="clearImageField('<?= h($mainField); ?>')" title="Remove image"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                        <small class="row-subtitle">Use Responsive Filemanager to choose the featured image.</small>
                    </fieldset>

                    <fieldset>
                        <legend>Capacity and prices</legend>
                        <div class="form-grid-4">
                            <div class="form-group"><label>Max adults</label><input type="number" min="0" name="max_adults" value="<?= h($row['max_adults']); ?>"></div>
                            <div class="form-group"><label>Max children</label><input type="number" min="0" name="max_children" value="<?= h($row['max_children']); ?>"></div>
                            <div class="form-group"><label>Max infants</label><input type="number" min="0" name="max_infants" value="<?= h($row['max_infants']); ?>"></div>
                            <div class="form-group"><label>Apartment size</label><input name="size_text" value="<?= h($row['size_text']); ?>"></div>
                        </div>
                        <div class="form-grid-4">
                            <div class="form-group"><label>Base adults</label><input type="number" min="1" name="base_adults" value="<?= h($row['base_adults']); ?>"></div>
                            <div class="form-group"><label>Price per night</label><input type="number" step="0.01" min="0" name="price_per_night" value="<?= h($row['price_per_night']); ?>"></div>
                            <div class="form-group"><label>Extra adult price</label><input type="number" step="0.01" min="0" name="extra_adult_price" value="<?= h($row['extra_adult_price']); ?>"></div>
                            <div class="form-group"><label>Child price</label><input type="number" step="0.01" min="0" name="child_price" value="<?= h($row['child_price']); ?>"></div>
                        </div>
                        <div class="form-grid-3">
                            <div class="form-group"><label>Infant price</label><input type="number" step="0.01" min="0" name="infant_price" value="<?= h($row['infant_price']); ?>"></div>
                            <div class="form-group"><label>Status</label><select name="status"><option value="active" <?= $row['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?= $row['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div>
                            <div class="form-group"><label>Sort order</label><input type="number" name="sort_order" value="<?= h($row['sort_order']); ?>"></div>
                        </div>
                        <label class="check-item"><input type="checkbox" name="show_price" value="1" <?= (int) $row['show_price'] === 1 ? 'checked' : ''; ?>> Show prices on website</label>
                    </fieldset>

                    <fieldset>
                        <legend>Apartment services</legend>
                        <div class="check-grid">
                            <?php foreach ($services as $service): ?>
                                <label class="check-item">
                                    <input type="checkbox" name="services[]" value="<?= (int) $service['id']; ?>" <?= in_array((int) $service['id'], $selectedServices, true) ? 'checked' : ''; ?>>
                                    <i class="<?= h($service['icon']); ?>"></i>
                                    <?= h($service['title']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Apartment gallery</legend>
                        <div class="admin-card-header" style="padding:0; box-shadow:none; border:0; background:transparent; margin-bottom:14px;">
                            <p>Choose all apartment photos from Responsive Filemanager and control their titles and sorting.</p>
                            <button type="button" class="btn light" onclick="addApartmentGalleryRow('galleryRows_<?= h($modalId); ?>', '', '', 0)"><i class="fa-solid fa-plus"></i> Add image</button>
                        </div>
                        <div class="gallery-editor" id="galleryRows_<?= h($modalId); ?>">
                            <?php foreach ($galleryRows as $imageRow): ?>
                                <div class="gallery-editor-row">
                                    <?php $galleryField = 'gallery_image_' . $modalId . '_' . (int) $imageRow['id']; ?>
                                    <div class="image-picker gallery-picker <?= normalize_upload_path($imageRow['image']) !== '' ? 'has-image' : ''; ?>">
                                        <img src="<?= admin_image_src($imageRow['image']); ?>" data-preview-for="<?= h($galleryField); ?>" alt="Gallery image">
                                        <input type="hidden" id="<?= h($galleryField); ?>" name="gallery_images[]" value="<?= h($imageRow['image']); ?>" onchange="refreshImagePreview('<?= h($galleryField); ?>')">
                                        <div class="image-actions">
                                            <button type="button" class="image-action image-edit" onclick="openFM('<?= h($galleryField); ?>', false)"><i class="fa-solid fa-pen"></i></button>
                                            <button type="button" class="image-action image-remove" onclick="this.closest('.gallery-editor-row').remove()"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                    </div>
                                    <div class="gallery-row-fields">
                                        <input name="gallery_titles[]" placeholder="Image title" value="<?= h($imageRow['title']); ?>">
                                        <input type="number" name="gallery_sort[]" placeholder="Sort" value="<?= h($imageRow['sort_order']); ?>">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>SEO</legend>
                        <div class="form-group"><label>SEO title</label><input name="seo_title" value="<?= h($row['seo_title']); ?>"></div>
                        <div class="form-group"><label>SEO description</label><textarea name="seo_description"><?= h($row['seo_description']); ?></textarea></div>
                        <div class="form-group"><label>SEO keywords</label><input name="seo_keywords" value="<?= h($row['seo_keywords']); ?>"></div>
                    </fieldset>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn light" data-modal-close>Cancel</button>
                    <button class="btn"><i class="fa-solid fa-floppy-disk"></i> Save apartment</button>
                </div>
            </form>
        </div>
    </div>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_apartment') {
        $id = (int) ($_POST['id'] ?? 0);
        require_permission('apartments', $id > 0 ? 'edit' : 'add');

        $title = trim((string) ($_POST['title'] ?? ''));

        if ($title === '') {
            admin_flash('Apartment title is required.', 'error');
            admin_redirect('/dashboard/apartments/');
        }

        $old = $defaultApartment;

        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM apartments WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $old = $stmt->fetch() ?: $defaultApartment;
        }

        $slug = ensure_unique_slug(
            $pdo,
            'apartments',
            slugify($_POST['slug'] !== '' ? (string) $_POST['slug'] : $title),
            $id
        );

        $mainImage = normalize_upload_path($_POST['main_image'] ?? $old['main_image']);
        $mainImage = upload_image('main_image_file', 'apartments/' . $slug, $mainImage) ?: $mainImage;

        $data = [
            $title,
            $slug,
            trim((string) ($_POST['short_description'] ?? '')),
            (string) ($_POST['description'] ?? ''),
            $mainImage,
            trim((string) ($_POST['size_text'] ?? '')),
            max(0, (int) ($_POST['max_adults'] ?? 0)),
            max(0, (int) ($_POST['max_children'] ?? 0)),
            max(0, (int) ($_POST['max_infants'] ?? 0)),
            max(1, (int) ($_POST['base_adults'] ?? 1)),
            max(0, (float) ($_POST['price_per_night'] ?? 0)),
            max(0, (float) ($_POST['extra_adult_price'] ?? 0)),
            max(0, (float) ($_POST['child_price'] ?? 0)),
            max(0, (float) ($_POST['infant_price'] ?? 0)),
            isset($_POST['show_price']) ? 1 : 0,
            admin_status_value((string) ($_POST['status'] ?? 'active'), ['active', 'inactive'], 'active'),
            (int) ($_POST['sort_order'] ?? 0),
            trim((string) ($_POST['seo_title'] ?? '')),
            trim((string) ($_POST['seo_description'] ?? '')),
            trim((string) ($_POST['seo_keywords'] ?? '')),
        ];

        if ($id > 0) {
            $pdo->prepare(
                'UPDATE apartments
                 SET title=?, slug=?, short_description=?, description=?, main_image=?, size_text=?, max_adults=?, max_children=?, max_infants=?, base_adults=?, price_per_night=?, extra_adult_price=?, child_price=?, infant_price=?, show_price=?, status=?, sort_order=?, seo_title=?, seo_description=?, seo_keywords=?, updated_at=NOW()
                 WHERE id=?'
            )->execute([...$data, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO apartments (title, slug, short_description, description, main_image, size_text, max_adults, max_children, max_infants, base_adults, price_per_night, extra_adult_price, child_price, infant_price, show_price, status, sort_order, seo_title, seo_description, seo_keywords, created_at, updated_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())'
            )->execute($data);
            $id = (int) $pdo->lastInsertId();
        }

        $pdo->prepare('DELETE FROM apartment_services WHERE apartment_id = ?')->execute([$id]);
        $insertService = $pdo->prepare('INSERT INTO apartment_services (apartment_id, service_id) VALUES (?, ?)');

        foreach (($_POST['services'] ?? []) as $serviceId) {
            $insertService->execute([$id, (int) $serviceId]);
        }

        save_apartment_gallery($pdo, $id);
        admin_flash('Apartment saved successfully.');
        admin_redirect('/dashboard/apartments/');
    }
}

if (isset($_GET['delete'])) {
    require_permission('apartments', 'delete');
    $id = (int) $_GET['delete'];
    $pdo->prepare('DELETE FROM apartments WHERE id = ?')->execute([$id]);
    admin_flash('Apartment deleted successfully.');
    admin_redirect('/dashboard/apartments/');
}

$rows = $pdo->query('SELECT * FROM apartments ORDER BY sort_order ASC, id DESC')->fetchAll();
$services = $pdo->query('SELECT * FROM services ORDER BY sort_order ASC, title ASC')->fetchAll();
$selectedMap = [];
$galleryMap = [];

if ($rows) {
    $ids = array_map(static fn($row) => (int) $row['id'], $rows);
    $in = implode(',', $ids);

    foreach ($pdo->query("SELECT apartment_id, service_id FROM apartment_services WHERE apartment_id IN ({$in})")->fetchAll() as $selected) {
        $selectedMap[(int) $selected['apartment_id']][] = (int) $selected['service_id'];
    }

    foreach ($pdo->query("SELECT * FROM apartment_images WHERE apartment_id IN ({$in}) ORDER BY sort_order ASC, id ASC")->fetchAll() as $image) {
        $galleryMap[(int) $image['apartment_id']][] = $image;
    }
}
?>

<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h2>Hotel apartments</h2>
        </div>
        <?php if (admin_can('apartments', 'add')): ?>
            <button class="btn" data-modal-open="#apartmentAddModal"><i class="fa-solid fa-plus"></i> Add Apartment</button>
        <?php endif; ?>
    </div>

    <?php if ($rows): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Apartment</th>
                        <th>Capacity</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><img class="thumb" src="<?= admin_image_src($row['main_image']); ?>" alt="<?= h($row['title']); ?>"></td>
                            <td>
                                <span class="row-title"><?= h($row['title']); ?></span>
                                <span class="row-subtitle">/apartment/<?= h($row['slug']); ?>/</span>
                            </td>
                            <td><?= (int) $row['max_adults']; ?> adults · <?= (int) $row['max_children']; ?> children · <?= (int) $row['max_infants']; ?> infants</td>
                            <td><?= (int) $row['show_price'] === 1 ? '$' . number_format((float) $row['price_per_night'], 2) : 'Hidden'; ?></td>
                            <td><span class="badge <?= h($row['status']); ?>"><?= h($row['status']); ?></span></td>
                            <td class="actions">
                                <?php if (admin_can('apartments', 'edit')): ?>
                                    <button class="btn sm" data-modal-open="#apartmentEditModal<?= (int) $row['id']; ?>"><i class="fa-solid fa-pen"></i> Edit</button>
                                <?php endif; ?>
                                <?php if (admin_can('apartments', 'delete')): ?>
                                    <a class="btn sm red" data-confirm="Delete this apartment?" href="/dashboard/apartments/?delete=<?= (int) $row['id']; ?>"><i class="fa-solid fa-trash"></i> Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="admin-empty">
            <i class="fa-solid fa-building-circle-plus"></i>
            <h2>No apartments yet</h2>
            <p>Start by adding your first hotel apartment.</p>
        </div>
    <?php endif; ?>
</div>

<?php
apartment_form_modal($defaultApartment, $services, [], [], 'apartmentAddModal', 'Add new apartment');

foreach ($rows as $row) {
    apartment_form_modal(
        array_merge($defaultApartment, $row),
        $services,
        $selectedMap[(int) $row['id']] ?? [],
        $galleryMap[(int) $row['id']] ?? [],
        'apartmentEditModal' . (int) $row['id'],
        'Edit apartment'
    );
}

include __DIR__ . '/admin-footer.php';
