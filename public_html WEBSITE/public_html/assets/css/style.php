<?php
require_once __DIR__ . '/../../inc/functions.php';
header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
:root {
    --primary: <?= setting('primary_color', '#b88746'); ?>;
    --secondary: <?= setting('secondary_color', '#152238'); ?>;
    --accent: <?= setting('accent_color', '#f7efe4'); ?>;
    --body: #5f6877;
    --heading: #111827;
    --white: #ffffff;
    --soft: #f8f5ef;
    --border: rgba(17, 24, 39, .11);
    --radius: 24px;
    --shadow: 0 24px 60px rgba(21, 34, 56, .12);
    --body-font: '<?= setting('body_font', 'Inter'); ?>', Arial, sans-serif;
    --heading-font: '<?= setting('heading_font', 'Inter'); ?>', Arial, sans-serif;
    --h1-size: <?= (int) setting('h1_size', '58'); ?>px;
    --h2-size: <?= (int) setting('h2_size', '40'); ?>px;
    --h3-size: <?= (int) setting('h3_size', '24'); ?>px;
    --p-size: <?= (int) setting('p_size', '16'); ?>px;
}
* { box-sizing: border-box; }
body { margin: 0; font-family: var(--body-font); color: var(--body); background: #fff; font-size: var(--p-size); line-height: 1.75; }
a { color: inherit; text-decoration: none; }
img { max-width: 100%; display: block; }
.container { width: min(1180px, calc(100% - 32px)); margin: 0 auto; }
h1,h2,h3,h4 { font-family: var(--heading-font); color: var(--heading); line-height: 1.16; margin: 0 0 16px; }
h1 { font-size: clamp(36px, 6vw, var(--h1-size)); letter-spacing: -1.5px; }
h2 { font-size: clamp(28px, 4vw, var(--h2-size)); letter-spacing: -1px; }
h3 { font-size: var(--h3-size); }
.topbar { background: var(--secondary); color: rgba(255,255,255,.86); font-size: 13px; }
.topbar-inner { min-height: 42px; display: flex; align-items: center; justify-content: space-between; gap: 18px; flex-wrap: wrap; }
.site-header { position: sticky; top: 0; z-index: 50; background: rgba(255,255,255,.93); backdrop-filter: blur(16px); box-shadow: 0 12px 40px rgba(0,0,0,.05); }
.nav-wrap { display: flex; align-items: center; justify-content: space-between; min-height: 86px; gap: 20px; }
.brand img { max-height: 58px; }
.main-nav { display: flex; align-items: center; gap: 8px; }
.main-nav a { padding: 10px 14px; border-radius: 999px; color: #152238 !important; font-weight: 700 !important; font-size: 14px; text-decoration: none; transition: all 0.2s ease; }
.main-nav a:hover { color: var(--primary) !important; background: rgba(184, 135, 70, 0.12) !important; }
.main-nav .nav-cta { background: var(--primary); color: #fff; padding-inline: 20px; box-shadow: 0 14px 30px rgba(184,135,70,.25); }
.menu-toggle { display: none; width: 46px; height: 46px; border: 0; border-radius: 14px; background: var(--accent); color: var(--secondary); font-size: 20px; }
.hero { position: relative; min-height: 680px; display: flex; align-items: center; overflow: hidden; background: var(--secondary); color: #fff; }
.hero::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(21,34,56,.88), rgba(21,34,56,.55), rgba(21,34,56,.22)); z-index: 1; }
.hero-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.hero .container { position: relative; z-index: 2; }
.hero-content { max-width: 710px; }
.eyebrow { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; background: rgba(255,255,255,.15); color: #fff; margin-bottom: 20px; font-weight: 700; }
.hero h1 { color: #fff; }
.hero p { color: rgba(255,255,255,.86); font-size: 18px; max-width: 620px; }
.btn-row { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 28px; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 22px; border-radius: 999px; background: var(--primary); color: #fff; font-weight: 800; border: 0; cursor: pointer; box-shadow: 0 18px 40px rgba(184,135,70,.22); }
.btn.secondary { background: #fff; color: var(--secondary); }
.section { padding: 90px 0; }
.section.soft { background: var(--soft); }
.section-head { display: flex; align-items: end; justify-content: space-between; gap: 20px; margin-bottom: 34px; }
.section-head p { max-width: 640px; margin: 0; }
.grid { display: grid; gap: 24px; }
.grid-3 { grid-template-columns: repeat(3, 1fr); }
.grid-4 { grid-template-columns: repeat(4, 1fr); }
.card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; box-shadow: 0 14px 44px rgba(21,34,56,.08); }
.apartment-card { transition: .25s ease; }
.apartment-card:hover { transform: translateY(-6px); box-shadow: var(--shadow); }
.apartment-card .image { height: 270px; position: relative; overflow: hidden; }
.apartment-card .image img { width: 100%; height: 100%; object-fit: cover; transition: .3s ease; }
.apartment-card:hover .image img { transform: scale(1.05); }
.badge { position: absolute; top: 16px; left: 16px; background: #fff; color: var(--primary); border-radius: 999px; padding: 8px 12px; font-weight: 800; font-size: 13px; }
.card-body { padding: 22px; }
.meta { display: flex; gap: 12px; flex-wrap: wrap; margin: 14px 0; color: #3d4656; font-weight: 600; font-size: 14px; }
.service-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
.service-pills span { display: inline-flex; gap: 6px; align-items: center; background: var(--accent); color: #62461f; padding: 7px 10px; border-radius: 999px; font-size: 13px; font-weight: 700; }
.price-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: 20px; padding-top: 18px; border-top: 1px solid var(--border); }
.price { color: var(--primary); font-size: 22px; font-weight: 900; }
.icon-card { padding: 26px; border-radius: var(--radius); background: #fff; border: 1px solid var(--border); box-shadow: 0 14px 36px rgba(21,34,56,.06); }
.icon-card i { width: 54px; height: 54px; display: grid; place-items: center; background: var(--accent); color: var(--primary); border-radius: 18px; font-size: 23px; margin-bottom: 18px; }
.page-hero { padding: 100px 0; background: linear-gradient(135deg, var(--secondary), #263a5c); color: #fff; }
.page-hero h1 { color: #fff; }
.breadcrumbs { color: rgba(255,255,255,.78); font-weight: 600; }
.detail-layout { display: grid; grid-template-columns: minmax(0, 1fr) 390px; gap: 30px; align-items: start; }
.detail-gallery { display: grid; grid-template-columns: 1.4fr .8fr; gap: 14px; margin-bottom: 26px; }
.detail-gallery img { height: 230px; width: 100%; object-fit: cover; border-radius: 20px; }
.detail-gallery img:first-child { grid-row: span 2; height: 474px; }
.panel { background: #fff; border-radius: var(--radius); border: 1px solid var(--border); box-shadow: 0 18px 50px rgba(21,34,56,.08); padding: 26px; }
.sticky { position: sticky; top: 130px; }
.form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
.form-group { margin-bottom: 14px; }
.form-group label { display: block; color: #111827; font-weight: 800; margin-bottom: 7px; }
input, select, textarea { width: 100%; border: 1px solid var(--border); border-radius: 14px; padding: 12px 13px; font: inherit; color: #111827; background: #fff; }
textarea { min-height: 130px; resize: vertical; }
.alert { padding: 14px 16px; border-radius: 16px; margin-bottom: 18px; font-weight: 700; }
.alert.success { background: #ecfdf3; color: #027a48; }
.alert.error { background: #fff1f3; color: #b42318; }
.gallery-grid { columns: 3 260px; column-gap: 18px; }
.gallery-item { break-inside: avoid; margin-bottom: 18px; border-radius: 24px; overflow: hidden; box-shadow: 0 18px 42px rgba(21,34,56,.12); }
.gallery-item img { width: 100%; }
.blog-card .image { height: 235px; overflow: hidden; }
.blog-card img { width: 100%; height: 100%; object-fit: cover; }
.faq-item { border: 1px solid var(--border); border-radius: 18px; background: #fff; margin-bottom: 14px; overflow: hidden; }
.faq-question { width: 100%; text-align: left; border: 0; background: #fff; color: var(--heading); padding: 18px 20px; font-weight: 900; font-size: 17px; cursor: pointer; display: flex; justify-content: space-between; gap: 15px; }
.faq-answer { display: none; padding: 0 20px 20px; }
.faq-item.open .faq-answer { display: block; }
.contact-grid { display: grid; grid-template-columns: .9fr 1.1fr; gap: 28px; }
.site-footer { background: var(--secondary); color: rgba(255,255,255,.78); padding-top: 70px; }
.footer-grid { display: grid; grid-template-columns: 1.3fr .7fr 1fr; gap: 34px; }
.footer-logo { max-height: 72px; filter: brightness(0) invert(1); margin-bottom: 18px; }
.site-footer h4 { color: #fff; }
.site-footer a { display: block; margin: 9px 0; }
.socials { display: flex; gap: 10px; margin-top: 18px; }
.socials a { width: 40px; height: 40px; display: grid; place-items: center; border-radius: 50%; background: rgba(255,255,255,.1); color: #fff; }
.copyright { margin-top: 50px; padding: 20px; text-align: center; border-top: 1px solid rgba(255,255,255,.1); }
.floating-whatsapp { position: fixed; right: 20px; bottom: 22px; width: 58px; height: 58px; border-radius: 50%; display: grid; place-items: center; background: #25d366; color: #fff; font-size: 28px; z-index: 60; box-shadow: 0 16px 40px rgba(37,211,102,.35); }
@media (max-width: 960px) {
    .menu-toggle { display: grid; place-items: center; }
    .main-nav { position: absolute; top: 128px; left: 16px; right: 16px; display: none; flex-direction: column; align-items: stretch; background: #fff; padding: 16px; border-radius: 20px; box-shadow: var(--shadow); }
    .main-nav.show { display: flex; }
    .grid-3, .grid-4, .detail-layout, .contact-grid, .footer-grid { grid-template-columns: 1fr; }
    .section-head { display: block; }
    .detail-gallery { grid-template-columns: 1fr; }
    .detail-gallery img, .detail-gallery img:first-child { height: 260px; grid-row: auto; }
    .sticky { position: static; }
}
@media (max-width: 640px) {
    .section { padding: 60px 0; }
    .hero { min-height: 590px; }
    .form-grid { grid-template-columns: 1fr; }
    .topbar-inner { justify-content: center; text-align: center; }
}

/* Modern polish update */
.topbar {
    background: linear-gradient(135deg, var(--secondary), #22395f);
    border-bottom: 1px solid rgba(255,255,255,.09);
}
.topbar-inner {
    min-height: 46px;
}
.topbar-left > span,
.topbar-right > a.topbar-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 12px;
    border-radius: 999px;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.08);
}
.topbar-inner i {
    color: var(--primary);
}
.site-header {
    border-bottom: 1px solid rgba(17,24,39,.06);
}

.section-head {
    max-width: 760px;
    margin: 0 auto 42px;
    text-align: center;
    display: block;
}
.section-head p {
    margin: 0 auto;
}
.section-kicker,
.eyebrow.soft-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 999px;
    background: linear-gradient(135deg, var(--accent), #fff);
    color: var(--primary);
    border: 1px solid rgba(184,135,70,.16);
    box-shadow: 0 12px 34px rgba(184,135,70,.1);
    font-weight: 900;
    margin-bottom: 14px;
}
.section-head h2::after,
.center-title h1::after,
.center-title h2::after {
    content: '';
    display: block;
    width: 74px;
    height: 4px;
    border-radius: 999px;
    margin: 16px auto 0;
    background: linear-gradient(90deg, transparent, var(--primary), transparent);
}
.section-action {
    margin-top: 22px;
}

.apartment-card,
.blog-card {
    border-radius: 28px;
    padding: 12px;
    background: linear-gradient(180deg, #fff, #fffaf4);
    border: 1px solid rgba(184,135,70,.14);
}
.apartment-card .card-body,
.blog-card .card-body {
    padding: 18px 10px 10px;
}
.apartment-image,
.blog-image {
    position: relative;
    display: block;
    height: 220px;
    border-radius: 22px;
    overflow: hidden;
    background: var(--soft);
}
.apartment-image img,
.blog-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .35s ease, filter .35s ease;
}
.apartment-card:hover .apartment-image img,
.blog-card:hover .blog-image img {
    transform: scale(1.055);
    filter: saturate(1.08);
}
.price-badge,
.date-badge {
    position: absolute;
    left: 14px;
    bottom: 14px;
    z-index: 2;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    max-width: calc(100% - 28px);
    padding: 9px 13px;
    border-radius: 999px;
    background: rgba(255,255,255,.93);
    color: var(--secondary);
    font-weight: 900;
    font-size: 13px;
    box-shadow: 0 12px 28px rgba(21,34,56,.16);
    backdrop-filter: blur(12px);
}
.price-badge {
    color: var(--primary);
}
.compact-meta {
    gap: 8px;
    margin: 12px 0;
}
.compact-meta span {
    background: #f8f5ef;
    border: 1px solid rgba(184,135,70,.14);
    padding: 6px 9px;
    border-radius: 999px;
    font-size: 12px;
}
.service-pills span {
    border: 1px solid rgba(184,135,70,.12);
    background: linear-gradient(135deg, var(--accent), #fff);
}
.card-link,
.read-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 18px;
    color: var(--primary);
    font-weight: 900;
}
.card-link i,
.read-link i {
    transition: transform .25s ease;
}
.card-link:hover i,
.read-link:hover i {
    transform: translateX(4px);
}

.services-grid {
    grid-template-columns: repeat(3, 1fr);
}
.icon-card {
    position: relative;
    overflow: hidden;
    transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
}
.icon-card::after {
    content: '';
    position: absolute;
    width: 120px;
    height: 120px;
    right: -45px;
    top: -45px;
    border-radius: 50%;
    background: rgba(184,135,70,.08);
}
.icon-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 24px 56px rgba(21,34,56,.11);
    border-color: rgba(184,135,70,.28);
}

.gallery-grid {
    columns: auto;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}
.gallery-item {
    position: relative;
    margin-bottom: 0;
    border-radius: 28px;
    border: 8px solid #fff;
    background: #fff;
    overflow: hidden;
    box-shadow: 0 22px 54px rgba(21,34,56,.13);
}
.gallery-item::after {
    content: '\f00e';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    inset: auto 16px 16px auto;
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    color: #fff;
    background: rgba(21,34,56,.72);
    opacity: 0;
    transform: translateY(10px);
    transition: .25s ease;
}
.gallery-item:hover::after {
    opacity: 1;
    transform: translateY(0);
}
.gallery-item img {
    height: 260px;
    object-fit: cover;
    transition: transform .35s ease;
}
.gallery-item:hover img {
    transform: scale(1.06);
}

.lightbox {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 28px;
    background: rgba(7, 13, 24, .88);
    backdrop-filter: blur(10px);
}
.lightbox.show {
    display: flex;
}
.lightbox img {
    max-width: min(1100px, 94vw);
    max-height: 86vh;
    border-radius: 24px;
    box-shadow: 0 28px 90px rgba(0,0,0,.45);
}
.lightbox-close {
    position: absolute;
    top: 22px;
    right: 22px;
    width: 46px;
    height: 46px;
    border: 0;
    border-radius: 50%;
    background: #fff;
    color: var(--secondary);
    font-size: 20px;
    cursor: pointer;
}

.page-hero {
    position: relative;
    overflow: hidden;
    text-align: center;
}
.page-hero::after {
    content: '';
    position: absolute;
    width: 420px;
    height: 420px;
    border-radius: 50%;
    background: rgba(184,135,70,.18);
    right: -160px;
    top: -190px;
}
.page-hero .container {
    position: relative;
    z-index: 1;
}
.page-hero p {
    max-width: 720px;
    margin: 0 auto;
    color: rgba(255,255,255,.82);
}

.contact-grid .panel,
.article-panel,
.detail-main-panel {
    background: linear-gradient(180deg, #fff, #fffaf4);
}
.contact-info-list p {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    border-radius: 16px;
    background: #fff;
    border: 1px solid rgba(184,135,70,.13);
}
.contact-info-list i {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: var(--accent);
    color: var(--primary);
}

.detail-gallery a {
    display: block;
    overflow: hidden;
    border-radius: 22px;
}
.detail-gallery img {
    transition: transform .35s ease;
}
.detail-gallery a:hover img {
    transform: scale(1.05);
}
.booking-panel {
    position: static !important;
}
.article-featured-image {
    width: 100%;
    height: 430px;
    object-fit: cover;
    margin-bottom: 28px;
    border: 10px solid #fff;
    border-radius: 30px;
    box-shadow: 0 24px 70px rgba(21,34,56,.13);
}

@media (max-width: 960px) {
    .services-grid,
    .gallery-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 640px) {
    .services-grid,
    .gallery-grid {
        grid-template-columns: 1fr;
    }
    .apartment-image,
    .blog-image {
        height: 205px;
    }
    .article-featured-image {
        height: 280px;
    }
}

.detail-gallery a:first-child {
    grid-row: span 2;
}
.detail-gallery a:first-child img {
    height: 474px;
}
.detail-gallery a:not(:first-child) img {
    height: 230px;
}
@media (max-width: 960px) {
    .detail-gallery a:first-child {
        grid-row: auto;
    }
    .detail-gallery a:first-child img,
    .detail-gallery a:not(:first-child) img {
        height: 260px;
    }
}

/* 2026 visual update from screenshot notes */
.site-header {
    position: relative;
    top: auto;
}
.site-header.is-sticky {
    position: sticky;
    top: 0;
}
.topbar {
    position: relative;
    z-index: 49;
}
.nav-wrap {
    background: transparent !important;
}
.services-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    align-items: stretch;
}
.services-grid .icon-card {
    min-height: 230px;
}
.site-footer {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at 12% 0%, rgba(184,135,70,.26), transparent 32%),
        linear-gradient(135deg, #101b2f, var(--secondary) 55%, #22395f);
}
.site-footer::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
    background-size: 46px 46px;
    pointer-events: none;
}
.site-footer .container,
.site-footer .copyright {
    position: relative;
    z-index: 1;
}
.footer-grid > div {
    padding: 22px;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 26px;
    background: rgba(255,255,255,.045);
    backdrop-filter: blur(12px);
}
.site-footer h4::after {
    content: '';
    display: block;
    width: 46px;
    height: 3px;
    border-radius: 999px;
    margin-top: 10px;
    background: var(--primary);
}
.site-footer a:hover {
    color: #fff;
    transform: translateX(3px);
}
.site-footer a {
    transition: .25s ease;
}

.detail-gallery-collage {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, .75fr) minmax(0, .75fr);
    grid-template-rows: 180px 180px;
    gap: 14px;
    padding: 18px;
    border-radius: 30px;
    background: #fff;
    box-shadow: 0 22px 60px rgba(21,34,56,.10);
    border: 1px solid rgba(184,135,70,.12);
}
.detail-gallery-collage .detail-gallery-tile {
    position: relative;
    border-radius: 22px;
    overflow: hidden;
    display: block;
}
.detail-gallery-collage .detail-gallery-tile.is-large {
    grid-row: 1 / span 2;
    grid-column: 1;
}
.detail-gallery-collage img,
.detail-gallery-collage a:first-child img,
.detail-gallery-collage a:not(:first-child) img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 0;
}
.gallery-more-overlay {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    color: #fff;
    font-size: 24px;
    font-weight: 900;
    background: rgba(17,24,39,.42);
    text-shadow: 0 4px 18px rgba(0,0,0,.45);
}
.hidden-lightbox-link {
    display: none !important;
}
.detail-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-top: 24px;
}
.detail-stat {
    position: relative;
    min-height: 118px;
    padding: 18px;
    border: 1px solid rgba(184,135,70,.14);
    border-radius: 22px;
    background: linear-gradient(145deg, #fff, #fffaf3);
    box-shadow: 0 15px 35px rgba(21,34,56,.07);
    overflow: hidden;
}
.detail-stat::after {
    content: '';
    position: absolute;
    right: -35px;
    top: -40px;
    width: 92px;
    height: 92px;
    border-radius: 50%;
    background: rgba(184,135,70,.08);
}
.detail-stat i {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: var(--accent);
    color: var(--primary);
    margin-bottom: 12px;
}
.detail-stat strong {
    display: block;
    color: var(--heading);
    font-size: 26px;
    line-height: 1;
    margin-bottom: 7px;
}
.detail-stat span {
    color: var(--body);
    font-weight: 700;
}
.detail-services-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}
.detail-service-card {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 16px;
    border-radius: 20px;
    background: #fff;
    border: 1px solid rgba(184,135,70,.14);
    box-shadow: 0 12px 30px rgba(21,34,56,.06);
}
.detail-service-card i {
    flex: 0 0 46px;
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 16px;
    color: var(--primary);
    background: var(--accent);
    font-size: 20px;
}
.detail-service-card h3 {
    font-size: 18px;
    margin-bottom: 5px;
}
.detail-service-card p {
    margin: 0;
    font-size: 14px;
    line-height: 1.55;
}
.booking-panel {
    border: 1px solid rgba(184,135,70,.16);
    background: linear-gradient(180deg, #fff, #fffaf4);
}
.guest-stepper-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 14px;
}
.guest-stepper {
    padding: 12px;
    border-radius: 18px;
    background: #fff;
    border: 1px solid rgba(184,135,70,.15);
}
.guest-stepper > span {
    display: block;
    color: var(--heading);
    font-weight: 900;
    font-size: 13px;
    margin-bottom: 8px;
}
.stepper-control {
    display: grid;
    grid-template-columns: 34px 1fr 34px;
    gap: 6px;
    align-items: center;
}
.stepper-control button {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 12px;
    color: #fff;
    background: var(--primary);
    font-size: 20px;
    font-weight: 900;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(184,135,70,.18);
}
.stepper-control input {
    height: 34px;
    padding: 0;
    text-align: center;
    border: 0;
    background: var(--soft);
    font-weight: 900;
}
.lightbox-prev,
.lightbox-next {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 54px;
    height: 54px;
    border: 0;
    border-radius: 50%;
    display: grid;
    place-items: center;
    color: var(--secondary);
    background: #fff;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 16px 40px rgba(0,0,0,.25);
}
.lightbox-prev { left: 24px; }
.lightbox-next { right: 24px; }
.lightbox-counter {
    position: absolute;
    left: 50%;
    bottom: 22px;
    transform: translateX(-50%);
    padding: 8px 14px;
    border-radius: 999px;
    color: #fff;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.16);
    font-weight: 800;
}
@media (max-width: 960px) {
    .detail-gallery-collage {
        grid-template-columns: repeat(2, 1fr);
        grid-template-rows: 230px 160px 160px;
    }
    .detail-gallery-collage .detail-gallery-tile.is-large {
        grid-column: 1 / -1;
        grid-row: auto;
    }
    .detail-stats,
    .detail-services-grid,
    .guest-stepper-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .main-nav {
        top: 100px;
    }
}
@media (max-width: 640px) {
    .detail-gallery-collage,
    .detail-stats,
    .detail-services-grid,
    .guest-stepper-grid {
        grid-template-columns: 1fr;
    }
    .detail-gallery-collage {
        grid-template-rows: none;
    }
    .detail-gallery-collage .detail-gallery-tile {
        height: 230px;
    }
    .lightbox-prev,
    .lightbox-next {
        width: 44px;
        height: 44px;
    }
    .lightbox-prev { left: 10px; }
    .lightbox-next { right: 10px; }
}
/* Force smaller sticky header height */
body .site-header.is-sticky,
body .site-header.sticky,
body .site-header.fixed,
body .site-header.scrolled,
body .main-header.is-sticky,
body .main-header.sticky,
body .main-header.fixed,
body .main-header.scrolled,
body header.is-sticky,
body header.sticky,
body header.fixed,
body header.scrolled {
    min-height: 62px !important;
    height: 62px !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    transition: all 0.25s ease !important;
}

/* Header inner wrapper */
body .site-header.is-sticky .container,
body .site-header.sticky .container,
body .site-header.fixed .container,
body .site-header.scrolled .container,
body .main-header.is-sticky .container,
body .main-header.sticky .container,
body .main-header.fixed .container,
body .main-header.scrolled .container,
body header.is-sticky .container,
body header.sticky .container,
body header.fixed .container,
body header.scrolled .container {
    min-height: 62px !important;
    height: 62px !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
}

/* Navbar row */
body .site-header.is-sticky .navbar,
body .site-header.sticky .navbar,
body .site-header.fixed .navbar,
body .site-header.scrolled .navbar,
body .main-header.is-sticky .navbar,
body .main-header.sticky .navbar,
body .main-header.fixed .navbar,
body .main-header.scrolled .navbar,
body header.is-sticky .navbar,
body header.sticky .navbar,
body header.fixed .navbar,
body header.scrolled .navbar {
    min-height: 62px !important;
    height: 62px !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
}

/* Logo size when sticky */
body .site-header.is-sticky img,
body .site-header.sticky img,
body .site-header.fixed img,
body .site-header.scrolled img,
body .main-header.is-sticky img,
body .main-header.sticky img,
body .main-header.fixed img,
body .main-header.scrolled img,
body header.is-sticky img,
body header.sticky img,
body header.fixed img,
body header.scrolled img {
    max-height: 42px !important;
    height: auto !important;
    width: auto !important;
    transition: all 0.25s ease !important;
}

/* Menu links smaller when sticky */
body .site-header.is-sticky a,
body .site-header.sticky a,
body .site-header.fixed a,
body .site-header.scrolled a,
body .main-header.is-sticky a,
body .main-header.sticky a,
body .main-header.fixed a,
body .main-header.scrolled a,
body header.is-sticky a,
body header.sticky a,
body header.fixed a,
body header.scrolled a {
    padding-top: 8px !important;
    padding-bottom: 8px !important;
    line-height: 1.2 !important;
}

/* Services cards: one card per row on mobile */
@media (max-width: 767px) {
    .services-grid,
    .grid.services-grid {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 16px !important;
    }

    .services-grid .icon-card,
    .grid.services-grid .icon-card {
        width: 100% !important;
        max-width: 100% !important;
        min-height: auto !important;
        margin: 0 !important;
    }
}

/* Tablet: optional 2 cards per row */
@media (min-width: 768px) and (max-width: 991px) {
    .services-grid,
    .grid.services-grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 18px !important;
    }
}

/* Desktop: 3 cards per row */
@media (min-width: 992px) {
    .services-grid,
    .grid.services-grid {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 22px !important;
    }
}

/* Detail stats: 2 cards per row on mobile */
@media (max-width: 767px) {
    .detail-stats {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
    }

    .detail-stats .detail-stat {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        margin: 0 !important;
    }
}

/* ===============================
   Fix Accessibility Contrast
   =============================== */

/* رابط Home النشط في القائمة */
.main-nav a.active,
.navbar a.active,
.site-nav a.active,
header nav a.active {
    color: #111827 !important;
    background-color: #f3d27a !important;
    font-weight: 700;
}

/* زر Book Now في الهيدر */
.nav-cta {
    color: #ffffff !important;
    background-color: #7a4a12 !important;
    border: 1px solid #7a4a12 !important;
    font-weight: 700;
}

.nav-cta:hover,
.nav-cta:focus {
    color: #ffffff !important;
    background-color: #5f370b !important;
    border-color: #5f370b !important;
}

/* أزرار View Gallery و Read Blog */
.btn,
a.btn {
    color: #ffffff !important;
    background-color: #7a4a12 !important;
    border: 1px solid #7a4a12 !important;
    font-weight: 700;
}

.btn:hover,
.btn:focus,
a.btn:hover,
a.btn:focus {
    color: #ffffff !important;
    background-color: #5f370b !important;
    border-color: #5f370b !important;
}

/* تحسين ظهور النص عند استخدام الأزرار فوق صور أو خلفيات */
.hero .btn,
.page-hero .btn,
.gallery .btn,
.blog .btn {
    color: #ffffff !important;
    background-color: #6b3f0f !important;
    border-color: #6b3f0f !important;
    text-shadow: none !important;
}

/* حالة التركيز من الكيبورد */
.nav-cta:focus-visible,
.btn:focus-visible,
a.btn:focus-visible,
nav a:focus-visible {
    outline: 3px solid #111827 !important;
    outline-offset: 3px;
}

/* ==========================================================================
   SIGNATURE HOUSE LUXOR - MASTER ENTERPRISE REDESIGN (HEADER, FOOTER, MAP, BG)
   ========================================================================== */

/* 1. Global Multi-Layer Luxury Background System */
body {
    background-color: #fbf9f5 !important;
    background-image:
        radial-gradient(circle at 8% 12%, rgba(184, 135, 70, 0.055) 0%, transparent 42%),
        radial-gradient(circle at 92% 88%, rgba(21, 34, 56, 0.045) 0%, transparent 48%),
        linear-gradient(rgba(21, 34, 56, 0.016) 1px, transparent 1px),
        linear-gradient(90deg, rgba(21, 34, 56, 0.016) 1px, transparent 1px) !important;
    background-size: 100% 100%, 100% 100%, 64px 64px, 64px 64px !important;
    background-attachment: fixed !important;
}

/* 2. Header & Brand Typography */
.brand {
    display: inline-flex !important;
    align-items: center !important;
    gap: 14px !important;
    text-decoration: none !important;
    transition: transform 0.25s ease;
}

.brand:hover {
    transform: translateY(-1px);
}

.brand img {
    max-height: 54px !important;
    width: auto !important;
    object-fit: contain !important;
    filter: drop-shadow(0 4px 10px rgba(0,0,0,0.08));
}

.brand-identity {
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    text-align: left !important;
}

.brand-title {
    font-family: var(--heading-font), 'Cinzel', Georgia, serif !important;
    font-size: 21px !important;
    font-weight: 800 !important;
    color: var(--secondary) !important;
    letter-spacing: -0.4px !important;
    line-height: 1.15 !important;
}

.brand-subtitle {
    font-size: 9.5px !important;
    font-weight: 800 !important;
    color: var(--primary) !important;
    letter-spacing: 2.4px !important;
    text-transform: uppercase !important;
    margin-top: 3px !important;
}

/* Enhanced Topbar */
.topbar {
    position: relative !important;
    z-index: 80 !important;
    background: linear-gradient(135deg, #0e1726 0%, #152238 60%, #1f3354 100%) !important;
    border-bottom: 1px solid rgba(255,255,255,0.08) !important;
    font-size: 13px !important;
}

.topbar-inner {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    min-height: 44px !important;
    gap: 16px !important;
}

.topbar-left,
.topbar-right {
    display: flex !important;
    align-items: center !important;
    gap: 16px !important;
    flex-wrap: wrap !important;
}

.topbar-divider {
    opacity: 0.3 !important;
}

.topbar-badge {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    padding: 3px 12px !important;
    border-radius: 999px !important;
    background: rgba(184, 135, 70, 0.24) !important;
    color: #ffd68a !important;
    font-weight: 700 !important;
    font-size: 11px !important;
    letter-spacing: 0.3px !important;
    border: 1px solid rgba(184, 135, 70, 0.35) !important;
}

.topbar-link {
    color: rgba(255,255,255,0.85) !important;
    transition: color 0.2s ease !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
}

.topbar-link:hover {
    color: #ffd68a !important;
}

.topbar-whatsapp {
    color: #3ae374 !important;
    font-weight: 700 !important;
}

/* Sticky Header Refinement */
.site-header {
    background: rgba(255, 255, 255, 0.94) !important;
    backdrop-filter: blur(18px) !important;
    border-bottom: 1px solid rgba(184, 135, 70, 0.12) !important;
    box-shadow: 0 10px 35px rgba(21, 34, 56, 0.05) !important;
}

.main-nav .nav-cta {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 11px 22px !important;
    border-radius: 999px !important;
    background: linear-gradient(135deg, #c9934e 0%, #b88746 50%, #9e6f33 100%) !important;
    color: #ffffff !important;
    font-weight: 800 !important;
    box-shadow: 0 10px 25px rgba(184, 135, 70, 0.30) !important;
    transition: all 0.25s ease !important;
}

.main-nav .nav-cta:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 14px 30px rgba(184, 135, 70, 0.40) !important;
}

/* 3. Real Interactive Google Maps & Location Section */
.location-map-section {
    padding: 95px 0 !important;
    position: relative !important;
}

.location-map-grid {
    display: grid !important;
    grid-template-columns: 1fr 1.3fr !important;
    gap: 34px !important;
    align-items: stretch !important;
    margin-top: 36px !important;
}

.location-info-card {
    padding: 38px 34px !important;
    border-radius: var(--radius) !important;
    background: #ffffff !important;
    border: 1px solid rgba(184, 135, 70, 0.18) !important;
    box-shadow: 0 20px 50px rgba(21, 34, 56, 0.08) !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
}

.location-info-card h3 {
    margin: 0 0 14px 0 !important;
    font-size: 24px !important;
    color: var(--secondary) !important;
}

.location-address {
    display: flex !important;
    gap: 12px !important;
    align-items: flex-start !important;
    color: #2c384e !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    line-height: 1.6 !important;
    margin-bottom: 24px !important;
}

.location-address i {
    color: var(--primary) !important;
    font-size: 20px !important;
    margin-top: 3px !important;
}

.proximity-list {
    display: flex !important;
    flex-direction: column !important;
    gap: 13px !important;
    margin-bottom: 28px !important;
}

.proximity-item {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
    padding: 12px 16px !important;
    border-radius: 16px !important;
    background: rgba(184, 135, 70, 0.055) !important;
    border: 1px solid rgba(184, 135, 70, 0.12) !important;
    transition: transform 0.2s ease, background 0.2s ease !important;
}

.proximity-item:hover {
    transform: translateX(4px) !important;
    background: rgba(184, 135, 70, 0.10) !important;
}

.proximity-icon {
    width: 40px !important;
    height: 40px !important;
    border-radius: 12px !important;
    display: grid !important;
    place-items: center !important;
    background: linear-gradient(135deg, #c9934e 0%, #b88746 100%) !important;
    color: #ffffff !important;
    font-size: 16px !important;
    flex-shrink: 0 !important;
    box-shadow: 0 6px 16px rgba(184, 135, 70, 0.25) !important;
}

.proximity-item strong {
    display: block !important;
    font-size: 14px !important;
    color: var(--heading) !important;
    font-weight: 700 !important;
}

.proximity-item span {
    display: block !important;
    font-size: 12px !important;
    color: var(--body) !important;
    margin-top: 2px !important;
}

.location-cta-box {
    display: flex !important;
    flex-direction: column !important;
    gap: 12px !important;
}

.btn-map-full {
    width: 100% !important;
    text-align: center !important;
    justify-content: center !important;
    padding: 14px 20px !important;
    font-size: 14.5px !important;
}

.map-frame-box {
    border-radius: var(--radius) !important;
    overflow: hidden !important;
    height: 100% !important;
    min-height: 480px !important;
    box-shadow: 0 20px 50px rgba(21, 34, 56, 0.10) !important;
    border: 1px solid rgba(21, 34, 56, 0.12) !important;
}

.map-frame-box iframe {
    display: block !important;
    width: 100% !important;
    height: 100% !important;
    min-height: 480px !important;
}

/* Contact page interactive map card */
.contact-map-card {
    background: #ffffff !important;
    border-radius: var(--radius) !important;
    padding: 34px !important;
    border: 1px solid rgba(184, 135, 70, 0.16) !important;
    box-shadow: 0 20px 50px rgba(21, 34, 56, 0.08) !important;
}

.contact-map-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 20px !important;
    margin-bottom: 24px !important;
    flex-wrap: wrap !important;
}

.contact-map-frame {
    border-radius: 20px !important;
    overflow: hidden !important;
    border: 1px solid rgba(21, 34, 56, 0.12) !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.06) !important;
}

.contact-map-frame iframe {
    display: block !important;
}

/* 4. Luxury 4-Column Footer */
.site-footer {
    background:
        radial-gradient(circle at 10% 0%, rgba(184, 135, 70, 0.28), transparent 35%),
        radial-gradient(circle at 90% 100%, rgba(184, 135, 70, 0.15), transparent 40%),
        linear-gradient(135deg, #0d1624 0%, #152238 55%, #1e3352 100%) !important;
    color: rgba(255, 255, 255, 0.82) !important;
    padding-top: 80px !important;
    position: relative !important;
    overflow: hidden !important;
}

.footer-grid {
    display: grid !important;
    grid-template-columns: 1.4fr 0.95fr 1fr 1.25fr !important;
    gap: 36px !important;
}

.footer-brand {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
    margin-bottom: 18px !important;
}

.footer-brand .footer-logo {
    max-height: 58px !important;
    width: auto !important;
    filter: brightness(0) invert(1) drop-shadow(0 4px 10px rgba(0,0,0,0.25)) !important;
    margin-bottom: 0 !important;
}

.footer-brand-name {
    font-family: var(--heading-font), 'Cinzel', Georgia, serif !important;
    font-size: 21px !important;
    font-weight: 800 !important;
    color: #ffffff !important;
    letter-spacing: -0.4px !important;
    display: block !important;
}

.footer-brand-sub {
    font-size: 9.5px !important;
    font-weight: 800 !important;
    color: #ffd68a !important;
    letter-spacing: 2.2px !important;
    text-transform: uppercase !important;
    display: block !important;
    margin-top: 2px !important;
}

.footer-desc {
    color: rgba(255, 255, 255, 0.74) !important;
    font-size: 14px !important;
    line-height: 1.7 !important;
    margin-bottom: 20px !important;
}

.footer-badges {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
    margin-bottom: 22px !important;
}

.footer-badge {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    color: #e6c88b !important;
    background: rgba(255, 255, 255, 0.08) !important;
    padding: 6px 12px !important;
    border-radius: 10px !important;
    border: 1px solid rgba(184, 135, 70, 0.28) !important;
}

.footer-grid > div {
    padding: 26px !important;
    border: 1px solid rgba(255, 255, 255, 0.09) !important;
    border-radius: 26px !important;
    background: rgba(255, 255, 255, 0.045) !important;
    backdrop-filter: blur(14px) !important;
}

.footer-grid h4 {
    color: #ffffff !important;
    font-size: 18px !important;
    font-weight: 800 !important;
    margin-bottom: 20px !important;
    position: relative !important;
}

.footer-grid a {
    color: rgba(255, 255, 255, 0.78) !important;
    font-size: 14px !important;
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 6px 0 !important;
    transition: all 0.25s ease !important;
}

.footer-grid a:hover {
    color: #ffd68a !important;
    transform: translateX(4px) !important;
}

.footer-highlight-link {
    color: #ffd68a !important;
    font-weight: 800 !important;
    margin-top: 10px !important;
    padding-top: 10px !important;
    border-top: 1px solid rgba(255, 255, 255, 0.10) !important;
}

.footer-contact-item {
    display: flex !important;
    align-items: flex-start !important;
    gap: 12px !important;
    margin: 12px 0 !important;
    color: rgba(255, 255, 255, 0.85) !important;
    font-size: 14px !important;
}

.footer-contact-item i {
    color: #ffd68a !important;
    font-size: 16px !important;
    margin-top: 4px !important;
    flex-shrink: 0 !important;
}

.footer-contact-item a {
    color: inherit !important;
    display: inline !important;
    padding: 0 !important;
}

.footer-map-action {
    margin: 16px 0 18px 0 !important;
}

.footer-map-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 10px 18px !important;
    border-radius: 12px !important;
    background: rgba(184, 135, 70, 0.26) !important;
    border: 1px solid rgba(184, 135, 70, 0.50) !important;
    color: #ffd68a !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    transition: all 0.25s ease !important;
}

.footer-map-btn:hover {
    background: var(--primary) !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 10px 25px rgba(184, 135, 70, 0.35) !important;
}

.copyright {
    margin-top: 60px !important;
    padding: 24px 0 !important;
    border-top: 1px solid rgba(255, 255, 255, 0.10) !important;
    background: rgba(0, 0, 0, 0.22) !important;
}

.copyright-inner {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 14px !important;
    font-size: 13px !important;
    color: rgba(255, 255, 255, 0.70) !important;
}

.copyright-badges {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    color: #ffd68a !important;
    font-weight: 600 !important;
}

/* Floating WhatsApp Pulsing Button */
.floating-whatsapp {
    position: fixed !important;
    right: 24px !important;
    bottom: 24px !important;
    width: 58px !important;
    height: 58px !important;
    border-radius: 50% !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: linear-gradient(135deg, #25d366 0%, #128c7e 100%) !important;
    color: #ffffff !important;
    font-size: 28px !important;
    line-height: 1 !important;
    z-index: 95 !important;
    box-shadow: 0 12px 30px rgba(37, 211, 102, 0.42) !important;
    transition: transform 0.25s ease, box-shadow 0.25s ease !important;
    animation: shlPulse 2.4s infinite !important;
    text-decoration: none !important;
    overflow: visible !important;
}

.floating-whatsapp i {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    line-height: 1 !important;
    margin: 0 !important;
}

.floating-whatsapp .floating-tooltip {
    position: absolute !important;
    right: 70px !important;
    top: 50% !important;
    transform: translateY(-50%) translateX(8px) !important;
    background: #0f172a !important;
    color: #ffffff !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    padding: 8px 14px !important;
    border-radius: 999px !important;
    border: 1px solid rgba(255, 255, 255, 0.14) !important;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.28) !important;
    white-space: nowrap !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transition: all 0.22s ease !important;
}

.floating-whatsapp:hover .floating-tooltip {
    opacity: 1 !important;
    visibility: visible !important;
    transform: translateY(-50%) translateX(0) !important;
}

[dir="rtl"] .floating-whatsapp .floating-tooltip {
    right: auto !important;
    left: 70px !important;
    transform: translateY(-50%) translateX(-8px) !important;
}

[dir="rtl"] .floating-whatsapp:hover .floating-tooltip {
    transform: translateY(-50%) translateX(0) !important;
}

.floating-whatsapp:hover {
    transform: scale(1.08) !important;
}

@keyframes shlPulse {
    0% {
        box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.60);
    }
    70% {
        box-shadow: 0 0 0 18px rgba(37, 211, 102, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(37, 211, 102, 0);
    }
}

/* Responsive adjustments */
@media (max-width: 1024px) {
    .footer-grid {
        grid-template-columns: 1fr 1fr !important;
    }
    .location-map-grid {
        grid-template-columns: 1fr !important;
    }
}

@media (max-width: 768px) {
    .brand-title {
        font-size: 18px !important;
    }
    .brand-subtitle {
        font-size: 8.5px !important;
        letter-spacing: 1.8px !important;
    }
    .footer-grid {
        grid-template-columns: 1fr !important;
    }
    .topbar-inner {
        justify-content: center !important;
        text-align: center !important;
    }
    .topbar-left,
    .topbar-right {
        justify-content: center !important;
    }
    .copyright-inner {
        justify-content: center !important;
        text-align: center !important;
    }
}

/* ==========================================================================
   DARK / LIGHT MODE & 5-LANGUAGE SWITCHER ARCHITECTURE
   ========================================================================== */

/* Header controls wrapper */
.nav-and-controls {
    display: flex !important;
    align-items: center !important;
    gap: 16px !important;
}

.topbar-controls,
.header-controls {
    display: inline-flex !important;
    align-items: center !important;
    gap: 10px !important;
    margin-left: 10px !important;
}

[dir="rtl"] .topbar-controls,
[dir="rtl"] .header-controls {
    margin-left: 0 !important;
    margin-right: 10px !important;
}

/* 1. Language Dropdown Component */
.lang-dropdown {
    position: relative !important;
}

.lang-dropdown-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    padding: 7px 12px !important;
    border-radius: 999px !important;
    border: 1px solid rgba(184, 135, 70, 0.35) !important;
    background: rgba(255, 255, 255, 0.90) !important;
    color: var(--secondary) !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    cursor: pointer !important;
    transition: all 0.25s ease !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04) !important;
}

.lang-dropdown-btn:hover {
    background: #ffffff !important;
    border-color: var(--primary) !important;
    box-shadow: 0 6px 16px rgba(184, 135, 70, 0.20) !important;
    transform: translateY(-1px) !important;
}

.lang-flag {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 14px !important;
    line-height: 1 !important;
}

.lang-flag svg {
    width: 18px !important;
    height: 13px !important;
    border-radius: 3px !important;
    display: block !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25) !important;
}

.lang-code {
    letter-spacing: 0.5px !important;
}

.lang-chevron {
    font-size: 10px !important;
    color: var(--primary) !important;
    transition: transform 0.25s ease !important;
}

.lang-dropdown.is-open .lang-chevron {
    transform: rotate(180deg) !important;
}

.lang-dropdown-menu {
    position: absolute !important;
    top: calc(100% + 8px) !important;
    right: 0 !important;
    min-width: 180px !important;
    background: #ffffff !important;
    border-radius: 18px !important;
    border: 1px solid rgba(184, 135, 70, 0.25) !important;
    box-shadow: 0 18px 45px rgba(21, 34, 56, 0.16) !important;
    padding: 8px !important;
    display: none !important;
    flex-direction: column !important;
    gap: 4px !important;
    z-index: 1000 !important;
}

.lang-dropdown.is-open .lang-dropdown-menu {
    display: flex !important;
    animation: shlFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
}

@keyframes shlFadeIn {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.lang-dropdown-menu .lang-menu-item,
.topbar .lang-dropdown-menu .lang-menu-item {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 9px 12px !important;
    border-radius: 10px !important;
    border: none !important;
    background: transparent !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #2c384e !important;
    text-decoration: none !important;
    transition: all 0.2s ease !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

.lang-dropdown-menu .lang-menu-item:hover,
.lang-dropdown-menu .lang-menu-item.is-active,
.topbar .lang-dropdown-menu .lang-menu-item:hover,
.topbar .lang-dropdown-menu .lang-menu-item.is-active {
    background: rgba(184, 135, 70, 0.12) !important;
    color: var(--primary) !important;
}

.lang-dropdown-menu span,
.topbar .lang-dropdown-menu span {
    border-radius: 0 !important;
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
    display: inline !important;
}

.lang-dropdown-menu .lang-flag,
.topbar .lang-dropdown-menu .lang-flag {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
}

.lang-name {
    flex: 1 !important;
}

.lang-check {
    color: var(--primary) !important;
    font-size: 12px !important;
}

/* 2. Theme Toggle Button Component (Dark / Light) */
.theme-toggle-btn {
    width: 38px !important;
    height: 38px !important;
    border-radius: 50% !important;
    border: 1px solid rgba(184, 135, 70, 0.35) !important;
    background: rgba(255, 255, 255, 0.90) !important;
    color: var(--secondary) !important;
    display: grid !important;
    place-items: center !important;
    cursor: pointer !important;
    font-size: 15px !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04) !important;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
}

.theme-toggle-btn:hover {
    transform: rotate(20deg) scale(1.08) !important;
    border-color: var(--primary) !important;
    background: #ffffff !important;
    color: var(--primary) !important;
    box-shadow: 0 6px 18px rgba(184, 135, 70, 0.25) !important;
}

/* Icon state toggles */
.theme-toggle-btn .icon-sun {
    display: none !important;
}

.theme-toggle-btn .icon-moon {
    display: block !important;
}

html.dark .theme-toggle-btn .icon-moon {
    display: none !important;
}

html.dark .theme-toggle-btn .icon-sun {
    display: block !important;
    color: #ffd68a !important;
}

/* 3. Dark Theme Comprehensive Styles (html.dark) */
html.dark body {
    background-color: #0b111e !important;
    background-image:
        radial-gradient(circle at 10% 12%, rgba(223, 183, 90, 0.06) 0%, transparent 45%),
        radial-gradient(circle at 90% 88%, rgba(30, 58, 95, 0.16) 0%, transparent 52%),
        linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px) !important;
    color: #cbd5e1 !important;
}

html.dark h1,
html.dark h2,
html.dark h3,
html.dark h4 {
    color: #f8fafc !important;
}

html.dark .site-header {
    background: rgba(11, 17, 30, 0.94) !important;
    border-bottom: 1px solid rgba(223, 183, 90, 0.20) !important;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.50) !important;
}

html.dark .brand-title {
    color: #ffffff !important;
}

html.dark .brand-subtitle {
    color: #dfb75a !important;
}

html.dark .main-nav a {
    color: #e2e8f0 !important;
}

html.dark .main-nav a:hover,
html.dark .main-nav a.active {
    color: #dfb75a !important;
    background: rgba(223, 183, 90, 0.16) !important;
}

html.dark .lang-dropdown-btn,
html.dark .theme-toggle-btn {
    background: rgba(18, 28, 46, 0.95) !important;
    border-color: rgba(223, 183, 90, 0.30) !important;
    color: #f8fafc !important;
}

html.dark .lang-dropdown-btn:hover,
html.dark .theme-toggle-btn:hover {
    background: #19273f !important;
    border-color: #dfb75a !important;
}

html.dark .lang-dropdown-menu,
html.dark .topbar .lang-dropdown-menu {
    background: #141f33 !important;
    border-color: rgba(223, 183, 90, 0.32) !important;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.70) !important;
}

html.dark .lang-menu-item,
html.dark .topbar .lang-dropdown-menu .lang-menu-item {
    color: #f1f5f9 !important;
}

html.dark .lang-menu-item:hover,
html.dark .lang-menu-item.is-active,
html.dark .topbar .lang-dropdown-menu .lang-menu-item:hover,
html.dark .topbar .lang-dropdown-menu .lang-menu-item.is-active {
    background: rgba(223, 183, 90, 0.22) !important;
    color: #ffd68a !important;
}

html.dark .card,
html.dark .icon-card,
html.dark .location-info-card,
html.dark .contact-map-card,
html.dark .detail-layout .card {
    background: #111a2d !important;
    border-color: rgba(223, 183, 90, 0.20) !important;
    box-shadow: 0 18px 50px rgba(0, 0, 0, 0.40) !important;
}

html.dark .section.soft {
    background: linear-gradient(180deg, #0e1627 0%, #111a2d 100%) !important;
    border-top: 1px solid rgba(223, 183, 90, 0.15) !important;
    border-bottom: 1px solid rgba(223, 183, 90, 0.15) !important;
}

html.dark .proximity-item {
    background: rgba(223, 183, 90, 0.08) !important;
    border-color: rgba(223, 183, 90, 0.18) !important;
}

html.dark .proximity-item strong {
    color: #f8fafc !important;
}

html.dark .proximity-item span {
    color: #94a3b8 !important;
}

html.dark .location-address {
    color: #e2e8f0 !important;
}

html.dark .hero-booking-box {
    background: rgba(14, 23, 38, 0.96) !important;
    border: 1px solid rgba(223, 183, 90, 0.28) !important;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.50) !important;
}

html.dark .hero-booking-field {
    border-color: rgba(255, 255, 255, 0.10) !important;
}

html.dark .hero-booking-field label {
    color: #ffd68a !important;
}

html.dark .hero-booking-input input,
html.dark .hero-booking-counter input,
html.dark .hero-mini-stepper input,
html.dark #hero_adults,
html.dark #hero_children {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    opacity: 1 !important;
}

html.dark .hero-booking-counter input,
html.dark .hero-mini-stepper input {
    background: rgba(255, 255, 255, 0.08) !important;
    border: 1px solid rgba(223, 183, 90, 0.28) !important;
}

html.dark .hero-booking-input input::placeholder {
    color: #94a3b8 !important;
}

html.dark .meta {
    color: #94a3b8 !important;
}

html.dark .service-pills span {
    background: rgba(223, 183, 90, 0.15) !important;
    color: #ffd68a !important;
    border: 1px solid rgba(223, 183, 90, 0.25) !important;
}

/* 4. Arabic RTL Specific Rules ([dir="rtl"]) */
[dir="rtl"] {
    font-family: 'Cairo', 'Alexandria', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
}

[dir="rtl"] .brand-identity {
    text-align: right !important;
}

[dir="rtl"] .lang-dropdown-menu {
    right: auto !important;
    left: 0 !important;
}

[dir="rtl"] .footer-grid a:hover {
    transform: translateX(-4px) !important;
}

[dir="rtl"] .proximity-item:hover {
    transform: translateX(-4px) !important;
}

[dir="rtl"] .floating-whatsapp {
    right: auto !important;
    left: 24px !important;
}

[dir="rtl"] .date-arrow {
    transform: rotate(180deg) !important;
    display: inline-block !important;
}

.site-footer .socials a {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 40px !important;
    height: 40px !important;
    border-radius: 50% !important;
    background: rgba(255, 255, 255, 0.1) !important;
    color: #fff !important;
    margin: 0 !important;
    padding: 0 !important;
}

.site-footer .socials a i {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    line-height: 1 !important;
    margin: 0 !important;
}

/* SweetAlert2 Toast & Popup Contrast Fix */
.swal2-popup {
    color: #1e293b !important;
}
html.dark .swal2-popup {
    background: #141f33 !important;
    color: #f8fafc !important;
    border: 1px solid rgba(223, 183, 90, 0.25) !important;
}

/* Dark Mode Panels, Detail Cards, Services & Inputs */
html.dark .panel,
html.dark .detail-main-panel,
html.dark .booking-panel,
html.dark .article-panel,
html.dark .contact-grid .panel,
html.dark .faq-item,
html.dark .faq-question {
    background: #111a2d !important;
    color: #e2e8f0 !important;
    border-color: rgba(223, 183, 90, 0.20) !important;
}

html.dark .detail-service-card,
html.dark .detail-stat,
html.dark .guest-stepper,
html.dark .contact-info-list p {
    background: #162238 !important;
    color: #e2e8f0 !important;
    border-color: rgba(223, 183, 90, 0.20) !important;
}

html.dark .detail-stat strong,
html.dark .detail-service-card h3,
html.dark .form-group label {
    color: #f8fafc !important;
}

html.dark .detail-stat span,
html.dark .detail-service-card p {
    color: #94a3b8 !important;
}

html.dark input,
html.dark select,
html.dark textarea {
    background: #0f172a !important;
    color: #f8fafc !important;
    border-color: rgba(223, 183, 90, 0.28) !important;
}

/* Dark Mode for booking.php */
html.dark .book-now-page {
    background: #0b111e !important;
    color: #cbd5e1 !important;
}

html.dark .book-card,
html.dark .book-card-head,
html.dark .book-card-header,
html.dark .book-summary,
html.dark .book-unit-card,
html.dark .book-step-card,
html.dark .book-empty-box,
html.dark .book-stepper-box,
html.dark .apartment-choice,
html.dark .guest-box,
html.dark .counter-box {
    background: #111a2d !important;
    color: #e2e8f0 !important;
    border-color: rgba(223, 183, 90, 0.22) !important;
}

html.dark .apartment-choice.is-selected {
    background: #17253e !important;
    border-color: #dfb75a !important;
    box-shadow: 0 10px 30px rgba(223, 183, 90, 0.16) !important;
}

html.dark .apartment-badge,
html.dark .apartment-meta span {
    background: rgba(223, 183, 90, 0.14) !important;
    color: #ffd68a !important;
    border-color: rgba(223, 183, 90, 0.25) !important;
}

html.dark .book-card label,
html.dark .book-label,
html.dark .counter-label,
html.dark .book-field label,
html.dark .book-section-title,
html.dark .book-section-head h3,
html.dark .form-section-title,
html.dark .book-card-head h2,
html.dark .book-card-header h2,
html.dark .book-empty-box strong,
html.dark .apartment-content h3,
html.dark .book-title,
html.dark .book-hero h1 {
    color: #f8fafc !important;
}

html.dark .book-card p,
html.dark .book-card-head p,
html.dark .book-card-header p,
html.dark .book-empty-box span,
html.dark .apartment-content p,
html.dark .book-subtitle,
html.dark .book-hero p {
    color: #94a3b8 !important;
}

/* Dark Mode for contact.php */
html.dark .contact-page {
    background: #0b111e !important;
    color: #cbd5e1 !important;
}

html.dark .contact-card,
html.dark .contact-card-head,
html.dark .contact-info-card,
html.dark .contact-social-box {
    background: #111a2d !important;
    color: #e2e8f0 !important;
    border-color: rgba(223, 183, 90, 0.22) !important;
}

html.dark .contact-head h1,
html.dark .contact-card-head h2,
html.dark .contact-info-card h2,
html.dark .contact-label,
html.dark .contact-social-title {
    color: #f8fafc !important;
}

html.dark .contact-head p,
html.dark .contact-info-card p {
    color: #94a3b8 !important;
}

html.dark .contact-social-links a {
    background: rgba(223, 183, 90, 0.14) !important;
    color: #ffd68a !important;
    border: 1px solid rgba(223, 183, 90, 0.25) !important;
}

/* Dark Mode for Flatpickr Calendar */
html.dark .flatpickr-calendar {
    background: #111a2d !important;
    border: 1px solid rgba(223, 183, 90, 0.28) !important;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.65) !important;
    color: #f8fafc !important;
}

html.dark .flatpickr-months .flatpickr-month,
html.dark .flatpickr-weekdays,
html.dark span.flatpickr-weekday {
    background: #111a2d !important;
    color: #e2e8f0 !important;
}

html.dark .flatpickr-current-month .flatpickr-monthDropdown-months,
html.dark .flatpickr-current-month input.cur-year {
    background: #162238 !important;
    color: #f8fafc !important;
}

html.dark .flatpickr-day {
    color: #e2e8f0 !important;
}

html.dark .flatpickr-day:hover {
    background: rgba(223, 183, 90, 0.22) !important;
    border-color: rgba(223, 183, 90, 0.4) !important;
}

html.dark .flatpickr-day.selected,
html.dark .flatpickr-day.startRange,
html.dark .flatpickr-day.endRange {
    background: #c9934e !important;
    border-color: #c9934e !important;
    color: #0e131f !important;
    font-weight: 700 !important;
}

html.dark .flatpickr-day.flatpickr-disabled {
    color: #475569 !important;
}

[dir="rtl"] .fa-angle-right {
    transform: rotate(180deg) !important;
}

