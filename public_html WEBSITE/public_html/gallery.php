<?php
require_once __DIR__ . '/inc/functions.php';
$items = get_gallery();
$meta = page_meta(['seo_title' => 'Photo Gallery | Signature House Luxor', 'seo_description' => 'Explore photos of Signature House Luxor serviced apartments.']);
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumbs"><?= h(t('nav_home')); ?> / <?= h(t('nav_gallery')); ?></div><h1><?= h(t('gallery_kicker')); ?></h1><p><?= h(t('gallery_page_sub')); ?></p></div></section>
<section class="section"><div class="container"><div class="section-head center-title"><span class="section-kicker"><i class="fa-regular fa-images"></i> <?= h(t('gallery_kicker')); ?></span><h2><?= h(t('gallery_sub_title')); ?></h2><p><?= h(t('gallery_sub_desc')); ?></p></div><div class="gallery-grid"><?php foreach ($items as $item) : ?><a class="gallery-item js-lightbox" href="<?= h(upload_url($item['image'])); ?>"><img src="<?= h(upload_url($item['image'])); ?>" alt="<?= h($item['title']); ?>"></a><?php endforeach; ?></div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
