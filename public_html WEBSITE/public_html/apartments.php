<?php

require_once __DIR__ . '/inc/functions.php';

$apartments = get_apartments();

$meta = page_meta([
    'seo_title'       => 'Hotel Apartments in Luxor | Signature House Luxor',
    'seo_description' => 'Browse serviced apartments in Luxor with modern facilities, flexible booking and comfortable layouts.',
]);

include __DIR__ . '/inc/header.php';

?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs">
            <?= h(t('nav_home')); ?> / <?= h(t('nav_apartments')); ?>
        </div>

        <h1><?= h(t('apartments_page_title')); ?></h1>

        <p>
            <?= h(t('apartments_page_desc')); ?>
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid grid-3">
            <?php foreach ($apartments as $apartment): ?>
                <?php include __DIR__ . '/inc/apartment-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/inc/footer.php'; ?>