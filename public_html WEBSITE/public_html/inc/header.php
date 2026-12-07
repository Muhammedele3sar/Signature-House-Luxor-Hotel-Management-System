<?php
require_once __DIR__ . '/seo.php';

$meta = $meta ?? page_meta();
$bodyClass = $bodyClass ?? '';

$seoContext = [
    'apartment' => $apartment ?? null,
    'apartments' => $apartments ?? [],
    'post' => $post ?? null,
    'posts' => $posts ?? [],
    'faqs' => $faqs ?? [],
    'gallery' => $items ?? ($gallery ?? []),
];

$seoPage = seo_meta_for_page($meta, $seoContext);
$seoSchema = seo_structured_data($seoPage, $seoContext);
?>
<!doctype html>
<html lang="<?= h(current_lang()); ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($seoPage['title']); ?></title>
<script>
(function() {
  try {
    const saved = localStorage.getItem('sh_theme');
    if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
  } catch(e) {}
})();
</script>
<meta name="description" content="<?= h($seoPage['description']); ?>">
<?php if (http_response_code() === 404): ?>
<meta name="robots" content="noindex, follow">
<?php endif; ?>
<?php if (trim((string) ($meta['keywords'] ?? '')) !== ''): ?>
<meta name="keywords" content="<?= h($meta['keywords']); ?>">
<?php endif; ?>
<link rel="canonical" href="<?= h($seoPage['canonical']); ?>">
<meta property="og:type" content="<?= h($seoPage['type']); ?>">
<meta property="og:site_name" content="<?= h(setting('site_name', 'Signature House Luxor')); ?>">
<?php
$ogLocaleMap = ['en' => 'en_US', 'ar' => 'ar_EG', 'fr' => 'fr_FR', 'de' => 'de_DE', 'zh' => 'zh_CN'];
$ogLocale = $ogLocaleMap[current_lang()] ?? 'en_US';
?>
<meta property="og:locale" content="<?= h($ogLocale); ?>">
<meta property="og:title" content="<?= h($seoPage['title']); ?>">
<meta property="og:description" content="<?= h($seoPage['description']); ?>">
<meta property="og:url" content="<?= h($seoPage['canonical']); ?>">
<meta property="og:image" content="<?= h($seoPage['image']); ?>">
<meta property="og:image:alt" content="<?= h($seoPage['title']); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= h($seoPage['title']); ?>">
<meta name="twitter:description" content="<?= h($seoPage['description']); ?>">
<meta name="twitter:image" content="<?= h($seoPage['image']); ?>">
<?php if ($seoPage['type'] === 'article' && $seoPage['published_at'] !== ''): ?>
<meta property="article:published_time" content="<?= h(date(DATE_ATOM, strtotime($seoPage['published_at']))); ?>">
<?php endif; ?>
<script type="application/ld+json"><?= json_encode(
    $seoSchema,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG |
    JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
); ?></script>
<link rel="icon" href="<?= h(asset('images/logo.webp')); ?>">
<?php
$bodyFont = trim((string) setting('body_font', 'Inter'));
if ($bodyFont === '') {
$bodyFont = 'Inter';
}
$googleFontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($bodyFont) . ':wght@300;400;500;600;700;800&display=swap';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" href="<?= h($googleFontUrl); ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript> <link rel="stylesheet" href="<?= h($googleFontUrl); ?>"></noscript>
<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/fontawesome.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/solid.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/brands.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/fontawesome.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/solid.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/brands.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</noscript>
<link rel="preload" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<?php if (setting('turnstile_booking_enabled', '0') === '1' || setting('turnstile_contact_enabled', '0') === '1') : ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?language=en" async defer ></script>
<?php endif; ?>
<?php
$styleVer = file_exists(__DIR__ . '/../assets/css/style.php') ? filemtime(__DIR__ . '/../assets/css/style.php') : time();
?>
<link rel="stylesheet" href="<?= h(asset('css/style.php') . '?v=' . $styleVer); ?>">
<style>
.topbar-controls { display: inline-flex !important; align-items: center !important; gap: 8px !important; margin-left: 8px !important; vertical-align: middle !important; }
[dir="rtl"] .topbar-controls { margin-left: 0 !important; margin-right: 8px !important; }
.lang-dropdown { position: relative !important; display: inline-block !important; }
.lang-dropdown-menu { display: none !important; position: absolute !important; top: calc(100% + 8px) !important; right: 0 !important; z-index: 9999 !important; }
.lang-dropdown.is-open .lang-dropdown-menu { display: flex !important; flex-direction: column !important; }
[dir="rtl"] .lang-dropdown-menu { right: auto !important; left: 0 !important; }
</style>
</head>
<body class="<?= h($bodyClass); ?> <?= is_rtl() ? 'is-rtl' : ''; ?>">
<?php include __DIR__ . '/maintenance-preview.php'; ?>
<div class="topbar">
<div class="container topbar-inner">
<div class="topbar-left">
<span><i class="fa-solid fa-location-dot"></i> <?= h(setting('site_address', 'Gazirat Al Awameyah, Luxor, Egypt')); ?></span>
<span class="topbar-divider">|</span>
<span class="topbar-badge"><i class="fa-solid fa-gem"></i> <?= h(t('best_rate_guarantee')); ?></span>
</div>
<div class="topbar-right">
<?php if (setting('site_phone')): ?>
<a href="tel:<?= h(setting('site_phone')); ?>" class="topbar-link"><i class="fa-solid fa-phone"></i> <?= h(setting('site_phone')); ?></a>
<?php endif; ?>
<?php if (setting('site_whatsapp')): ?>
<a href="https://wa.me/<?= h(preg_replace('/\D+/', '', setting('site_whatsapp'))); ?>" class="topbar-link topbar-whatsapp" rel="noopener nofollow" target="_blank"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
<?php endif; ?>

<div class="topbar-controls">
<?php
$currentLangCode = current_lang();
$languagesList = supported_languages();
$currentLangData = $languagesList[$currentLangCode] ?? $languagesList['en'];
?>
<!-- 5 Official Languages Switcher -->
<div class="lang-dropdown" id="langDropdown">
<button type="button" class="lang-dropdown-btn" id="langDropdownBtn" aria-expanded="false" aria-label="Select Language">
<span class="lang-flag"><?= $currentLangData['flag']; ?></span>
<span class="lang-code"><?= strtoupper($currentLangCode); ?></span>
<i class="fa-solid fa-chevron-down lang-chevron"></i>
</button>
<div class="lang-dropdown-menu" id="langDropdownMenu">
<?php foreach ($languagesList as $code => $info): ?>
<a href="<?= h(lang_url($code)); ?>" class="lang-menu-item <?= $code === $currentLangCode ? 'is-active' : ''; ?>">
<span class="lang-flag"><?= $info['flag']; ?></span>
<span class="lang-name"><?= h($info['native']); ?> (<?= strtoupper($code); ?>)</span>
<?php if ($code === $currentLangCode): ?>
<i class="fa-solid fa-check lang-check"></i>
<?php endif; ?>
</a>
<?php endforeach; ?>
</div>
</div>

<!-- Dark / Light Mode Toggle Button -->
<button type="button" class="theme-toggle-btn" id="themeToggleBtn" aria-label="<?= h(t('theme_toggle')); ?>" title="<?= h(t('theme_toggle')); ?>">
<i class="fa-solid fa-moon icon-moon"></i>
<i class="fa-solid fa-sun icon-sun"></i>
</button>
</div>
</div>
</div>
</div>
<header class="site-header <?= setting('sticky_header_enabled', '1') === '1' ? 'is-sticky' : ''; ?>">
<div class="container nav-wrap">
<a class="brand" href="<?= h(url()); ?>" aria-label="Signature House Luxor homepage">
<img src="<?= h(asset('images/logo.webp')); ?>" alt="<?= h(setting('site_name', 'Signature House Luxor')); ?>" width="54" height="54">
<div class="brand-identity">
<span class="brand-title">Signature House</span>
<span class="brand-subtitle">LUXOR • EGYPT</span>
</div>
</a>

<button class="menu-toggle" type="button" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>

<nav class="main-nav">
<a class="<?= is_active('/'); ?>" href="<?= h(url()); ?>"><?= h(t('nav_home')); ?></a>
<a class="<?= is_active('/apartment/'); ?>" href="<?= h(url('apartment/')); ?>"><?= h(t('nav_apartments')); ?></a>
<a class="<?= is_active('/gallery/'); ?>" href="<?= h(url('gallery/')); ?>"><?= h(t('nav_gallery')); ?></a>
<a class="<?= is_active('/blog/'); ?>" href="<?= h(url('blog/')); ?>"><?= h(t('nav_blog')); ?></a>
<a class="<?= is_active('/faq/'); ?>" href="<?= h(url('faq/')); ?>"><?= h(t('nav_faq')); ?></a>
<a class="<?= is_active('/contact-us/'); ?>" href="<?= h(url('contact-us/')); ?>"><?= h(t('nav_contact')); ?></a>
<a class="nav-cta" href="<?= h(url('booking/')); ?>"><i class="fa-regular fa-calendar-check"></i> <?= h(t('nav_book_now')); ?></a>
</nav>
</div>
</header>
<main>
