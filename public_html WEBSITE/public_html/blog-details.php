<?php
require_once __DIR__ . '/inc/functions.php';
$slug = $_GET['slug'] ?? '';
$post = get_post_by_slug($slug);
if (!$post) { http_response_code(404); include __DIR__ . '/not-found.php'; exit; }
$meta = page_meta($post);
include __DIR__ . '/inc/header.php';
$publishedDate = !empty($post['published_at']) ? date('M d, Y', strtotime($post['published_at'])) : '';
?>
<section class="page-hero"><div class="container"><div class="breadcrumbs">Home / Blog / <?= h($post['title']); ?></div><h1><?= h($post['title']); ?></h1><p><?= h($post['excerpt']); ?></p></div></section>
<section class="section soft">
    <div class="container" style="max-width:960px">
        <div class="section-head center-title">
            <?php if ($publishedDate !== '') : ?><span class="section-kicker"><i class="fa-regular fa-calendar"></i> <?= h($publishedDate); ?></span><?php endif; ?>
            <h2><?= h($post['title']); ?></h2>
        </div>
        <img class="article-featured-image js-lightbox-image" src="<?= h(upload_url($post['image'])); ?>" alt="<?= h($post['title']); ?>">
        <div class="panel article-panel"><?= $post['content']; ?></div>
    </div>
</section>
<?php include __DIR__ . '/inc/footer.php'; ?>
