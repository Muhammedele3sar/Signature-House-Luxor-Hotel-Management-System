<?php
require_once __DIR__ . '/inc/functions.php';
$faqs = get_faqs();
$meta = page_meta(['seo_title' => 'FAQ | Signature House Luxor', 'seo_description' => 'Frequently asked questions about Signature House Luxor apartments, booking and services.']);
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumbs"><?= h(t('nav_home')); ?> / <?= h(t('nav_faq')); ?></div><h1><?= h(t('faq_page_title')); ?></h1><p><?= h(t('faq_page_desc')); ?></p></div></section>
<section class="section soft"><div class="container" style="max-width:900px"><?php foreach ($faqs as $faq) : ?><div class="faq-item"><button class="faq-question" type="button"><span><?= h($faq['question']); ?></span><i class="fa-solid fa-plus"></i></button><div class="faq-answer"><p><?= nl2br(h($faq['answer'])); ?></p></div></div><?php endforeach; ?></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
