<?php
require_once __DIR__ . '/inc/functions.php';
$posts = get_posts();
$meta = page_meta(['seo_title' => 'Blog | Signature House Luxor', 'seo_description' => 'Read useful articles about staying in hotel apartments and visiting Luxor.']);
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumbs"><?= h(t('nav_home')); ?> / <?= h(t('nav_blog')); ?></div><h1><?= h(t('blog_kicker')); ?></h1><p><?= h(t('blog_page_desc')); ?></p></div></section>
<section class="section"><div class="container"><div class="grid grid-3"><?php foreach ($posts as $post) include __DIR__ . '/inc/blog-card.php'; ?></div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
