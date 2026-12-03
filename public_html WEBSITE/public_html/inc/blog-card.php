<?php
$publishedDate = '';
if (!empty($post['published_at'])) {
    $publishedDate = date('M d, Y', strtotime($post['published_at']));
}
?>
<article class="card blog-card">
    <a class="blog-image" href="<?= h(url('blog/' . $post['slug'] . '/')); ?>">
        <img src="<?= h(upload_url($post['image'])); ?>" alt="<?= h($post['title']); ?>">
        <?php if ($publishedDate !== '') : ?>
            <span class="date-badge"><i class="fa-regular fa-calendar"></i><?= h($publishedDate); ?></span>
        <?php endif; ?>
    </a>
    <div class="card-body">
        <h3><a href="<?= h(url('blog/' . $post['slug'] . '/')); ?>"><?= h($post['title']); ?></a></h3>
        <p><?= h($post['excerpt']); ?></p>
        <a class="read-link" href="<?= h(url('blog/' . $post['slug'] . '/')); ?>"><?= h(t('read_article')); ?> <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</article>
