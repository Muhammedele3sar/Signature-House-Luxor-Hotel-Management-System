<?php

require_once __DIR__ . '/inc/functions.php';

http_response_code(404);

$meta = page_meta([
    'seo_title' => 'Page Not Found | Signature House Luxor',
    'seo_description' => 'This page does not exist. Explore Signature House Luxor apartments and services.',
]);

include __DIR__ . '/inc/header.php';
?>
<section class="page-hero">
    <div class="container">
        <h1>Page Not Found</h1>
        <p>The page you are looking for is not available.</p>
        <a class="btn" href="<?= h(url()); ?>">Back Home</a>
    </div>
</section>
<?php include __DIR__ . '/inc/footer.php'; ?>
