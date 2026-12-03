</main>
<footer class="site-footer">
<div class="container footer-grid">
<div class="footer-col-about">
<div class="footer-brand">
<img class="footer-logo" src="<?= h(asset('images/logo.webp')); ?>" alt="<?= h(setting('site_name', 'Signature House Luxor')); ?>" width="64" height="64" loading="lazy" decoding="async">
<div class="footer-brand-text">
<span class="footer-brand-name">Signature House</span>
<span class="footer-brand-sub">LUXOR • EGYPT</span>
</div>
</div>
<p class="footer-desc"><?= h(current_lang() === 'en' ? setting('site_footer_about', t('footer_about')) : t('footer_about')); ?></p>
<div class="footer-badges">
<span class="footer-badge"><i class="fa-solid fa-gem"></i> <?= h(t('footer_badge_rate')); ?></span>
<span class="footer-badge"><i class="fa-solid fa-headset"></i> <?= h(t('footer_badge_care')); ?></span>
<span class="footer-badge"><i class="fa-solid fa-water"></i> <?= h(t('footer_badge_nile')); ?></span>
</div>
<div class="socials">
<?php
$socialLinks = [
'facebook' => ['icon' => 'fa-brands fa-facebook-f','label' => 'Facebook',],
'instagram' => ['icon' => 'fa-brands fa-instagram','label' => 'Instagram',],
'twitter' => ['icon' => 'fa-brands fa-x-twitter','label' => 'X / Twitter',],
'youtube' => ['icon' => 'fa-brands fa-youtube','label' => 'YouTube',],
'tripadvisor' => ['icon' => 'fa-brands fa-tripadvisor','label' => 'Tripadvisor',],
'booking' => ['icon' => 'fa-solid fa-hotel','label' => 'Booking.com',],
'google_maps' => ['icon' => 'fa-solid fa-map-location-dot','label' => 'Google Maps',],
];
?>
<?php foreach ($socialLinks as $key => $social) : ?>
<?php $url = trim((string) setting('social_' . $key)); ?>
<?php if ($url !== '') : ?>
<a
href="<?= h($url); ?>"
target="_blank"
rel="noopener nofollow"
aria-label="<?= h($social['label']); ?>"
title="<?= h($social['label']); ?>"
>
<i class="<?= h($social['icon']); ?>"></i>
</a>
<?php endif; ?>
<?php endforeach; ?>
</div>
</div>

<div>
<h4><?= h(t('footer_quick_links')); ?></h4>
<a href="<?= h(url()); ?>"><i class="fa-solid fa-angle-right"></i> <?= h(t('nav_home')); ?></a>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-angle-right"></i> <?= h(t('nav_apartments')); ?></a>
<a href="<?= h(url('gallery/')); ?>"><i class="fa-solid fa-angle-right"></i> <?= h(t('nav_gallery')); ?></a>
<a href="<?= h(url('blog/')); ?>"><i class="fa-solid fa-angle-right"></i> <?= h(t('nav_blog')); ?></a>
<a href="<?= h(url('faq/')); ?>"><i class="fa-solid fa-angle-right"></i> <?= h(t('nav_faq')); ?></a>
<a href="<?= h(url('contact-us/')); ?>"><i class="fa-solid fa-angle-right"></i> <?= h(t('nav_contact')); ?></a>
<a href="<?= h(url('booking/')); ?>" class="footer-highlight-link"><i class="fa-regular fa-calendar-check"></i> <?= h(t('nav_book_now')); ?></a>
</div>

<div>
<h4><?= h(t('footer_accommodations')); ?></h4>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-bed"></i> Deluxe Apartment</a>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-bed"></i> Nile View Apartment</a>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-bed"></i> Family Apartment</a>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-bed"></i> Superior Studio</a>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-bed"></i> Executive Apartment</a>
<a href="<?= h(url('apartment/')); ?>"><i class="fa-solid fa-bed"></i> Comfort Suite</a>
</div>

<div>
<h4><?= h(t('footer_contact_loc')); ?></h4>

<?php if (setting('site_address') !== ''): ?>
<p class="footer-contact-item">
<i class="fa-solid fa-location-dot"></i>
<span><?= h(setting('site_address', '22 Behind AlShaab Club St, Gazirat Al Awameyah, Luxor')); ?></span>
</p>
<p class="footer-map-action">
<a href="<?= h(setting('social_google_maps') !== '' ? setting('social_google_maps') : 'https://maps.google.com/maps?q=22+Behind+AlShaab+Club+St,+Gazirat+Al+Awameyah,+Luxor,+Egypt'); ?>" target="_blank" rel="noopener nofollow" class="footer-map-btn">
<i class="fa-solid fa-map-marked-alt"></i> <?= h(t('btn_open_google_maps')); ?>
</a>
</p>
<?php endif; ?>

<?php if (setting('site_phone') !== ''): ?>
<p class="footer-contact-item">
<a href="tel:<?= h(setting('site_phone')); ?>">
<i class="fa-solid fa-phone"></i>
<?= h(setting('site_phone')); ?>
</a>
</p>
<?php endif; ?>

<?php if (setting('site_whatsapp') !== ''): ?>
<p class="footer-contact-item">
<a href="https://wa.me/<?= h(preg_replace('/\D+/', '', setting('site_whatsapp'))); ?>" target="_blank" rel="noopener nofollow">
<i class="fa-brands fa-whatsapp"></i>
<?= h(setting('site_whatsapp')); ?> (WhatsApp Direct)
</a>
</p>
<?php endif; ?>

<?php if (setting('site_email') !== ''): ?>
<p class="footer-contact-item">
<a href="mailto:<?= h(setting('site_email')); ?>">
<i class="fa-solid fa-envelope"></i>
<?= h(setting('site_email')); ?>
</a>
</p>
<?php endif; ?>
</div>
</div>
<div class="copyright">
<div class="container copyright-inner">
<span>© <?= date('Y'); ?> <strong><?= h(setting('site_name', 'Signature House Luxor')); ?></strong>. <?= h(t('footer_rights')); ?></span>
<span class="copyright-badges">
<i class="fa-solid fa-lock"></i> <?= h(t('ssl_protected')); ?>
</span>
</div>
</div>
</footer>
<a class="floating-whatsapp" aria-label="<?= h(t('whatsapp_chat')); ?>" href="https://wa.me/<?= h(preg_replace('/\D+/', '', setting('site_whatsapp'))); ?>" target="_blank" rel="noopener nofollow">
<i class="fa-brands fa-whatsapp"></i>
<span class="floating-tooltip"><?= h(t('whatsapp_chat')); ?></span>
</a>
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$loadSweetAlertPages = ['contact-us.php','booking.php','apartment-details.php',];
$loadFlatpickrPages = ['booking.php','apartment-details.php',];
?>
<?php if (in_array($currentPage, $loadSweetAlertPages, true)): ?><script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script><?php endif; ?>
<?php if (in_array($currentPage, $loadFlatpickrPages, true)): ?><script defer src="https://cdn.jsdelivr.net/npm/flatpickr"></script><?php endif; ?>
<script src="<?= h(asset('js/app.js') . '?v=1.2.0'); ?>"></script>
</body>
</html>
