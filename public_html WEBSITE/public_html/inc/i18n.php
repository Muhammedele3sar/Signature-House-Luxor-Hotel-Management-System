<?php
declare(strict_types=1);

if (function_exists('safe_session_init')) {
    safe_session_init();
} elseif (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/**
 * 5 OFFICIAL SUPPORTED LANGUAGES (with crisp cross-platform SVG flags)
 */
function supported_languages(): array
{
    return [
        'en' => [
            'code' => 'en',
            'name' => 'English',
            'native' => 'English',
            'flag' => '<svg viewBox="0 0 60 30" aria-hidden="true"><clipPath id="s"><path d="M0,0 v30 h60 v-30 z"/></clipPath><path d="M0,0 v30 h60 v-30 z" fill="#012169"/><path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/><path d="M0,0 L60,30 M60,0 L0,30" stroke="#C8102E" stroke-width="4"/><path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/><path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/></svg>',
            'dir' => 'ltr',
        ],
        'ar' => [
            'code' => 'ar',
            'name' => 'Arabic',
            'native' => 'العربية',
            'flag' => '<svg viewBox="0 0 3 2" aria-hidden="true"><rect width="3" height="2" fill="#ce1126"/><rect width="3" height="1.333" y="0.667" fill="#fff"/><rect width="3" height="0.667" y="1.333" fill="#000"/><circle cx="1.5" cy="1" r="0.18" fill="#c09300"/></svg>',
            'dir' => 'rtl',
        ],
        'fr' => [
            'code' => 'fr',
            'name' => 'French',
            'native' => 'Français',
            'flag' => '<svg viewBox="0 0 3 2" aria-hidden="true"><rect width="1" height="2" fill="#002395"/><rect width="1" height="2" x="1" fill="#fff"/><rect width="1" height="2" x="2" fill="#ED2939"/></svg>',
            'dir' => 'ltr',
        ],
        'de' => [
            'code' => 'de',
            'name' => 'German',
            'native' => 'Deutsch',
            'flag' => '<svg viewBox="0 0 5 3" aria-hidden="true"><rect width="5" height="3" fill="#000"/><rect width="5" height="2" y="1" fill="#DD0000"/><rect width="5" height="1" y="2" fill="#FFCE00"/></svg>',
            'dir' => 'ltr',
        ],
        'zh' => [
            'code' => 'zh',
            'name' => 'Chinese',
            'native' => '中文',
            'flag' => '<svg viewBox="0 0 30 20" aria-hidden="true"><rect width="30" height="20" fill="#DE2910"/><polygon points="5,2 6,5 3,3 7,3 4,5" fill="#FFDE00"/><circle cx="10" cy="2.5" r="0.7" fill="#FFDE00"/><circle cx="11.5" cy="4.5" r="0.7" fill="#FFDE00"/><circle cx="11.5" cy="7" r="0.7" fill="#FFDE00"/><circle cx="10" cy="9" r="0.7" fill="#FFDE00"/></svg>',
            'dir' => 'ltr',
        ],
    ];
}

/**
 * Initialize language from URL, Cookie, Session or default
 */
function init_language(): string
{
    $supported = array_keys(supported_languages());
    $lang = 'en';

    if (!empty($_GET['lang']) && in_array(strtolower((string) $_GET['lang']), $supported, true)) {
        $lang = strtolower((string) $_GET['lang']);
        $_SESSION['site_lang'] = $lang;
        if (!headers_sent()) {
            @setcookie('site_lang', $lang, [
                'expires' => time() + (86400 * 365),
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    } elseif (!empty($_SESSION['site_lang']) && in_array((string) $_SESSION['site_lang'], $supported, true)) {
        $lang = (string) $_SESSION['site_lang'];
    } elseif (!empty($_COOKIE['site_lang']) && in_array((string) $_COOKIE['site_lang'], $supported, true)) {
        $lang = (string) $_COOKIE['site_lang'];
        $_SESSION['site_lang'] = $lang;
    }

    return $lang;
}

function current_lang(): string
{
    static $lang = null;
    if ($lang === null) {
        $lang = init_language();
    }
    return $lang;
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

function lang_url(string $code): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '/';
    parse_str($parts['query'] ?? '', $query);
    $query['lang'] = $code;
    return $path . '?' . http_build_query($query);
}

/**
 * Translation Dictionary
 */
function translations_catalog(): array
{
    return [
        // Navigation & Header
        'nav_home' => [
            'en' => 'Home',
            'ar' => 'الرئيسية',
            'fr' => 'Accueil',
            'de' => 'Startseite',
            'zh' => '首页',
        ],
        'nav_apartments' => [
            'en' => 'Apartments',
            'ar' => 'الشقق والأجنحة',
            'fr' => 'Appartements',
            'de' => 'Apartments',
            'zh' => '公寓套房',
        ],
        'nav_gallery' => [
            'en' => 'Gallery',
            'ar' => 'معرض الصور',
            'fr' => 'Galerie',
            'de' => 'Galerie',
            'zh' => '图集',
        ],
        'nav_blog' => [
            'en' => 'Blog',
            'ar' => 'المدونة',
            'fr' => 'Blog',
            'de' => 'Blog',
            'zh' => '博客',
        ],
        'nav_faq' => [
            'en' => 'FAQ',
            'ar' => 'الأسئلة الشائعة',
            'fr' => 'FAQ',
            'de' => 'FAQ',
            'zh' => '常见问题',
        ],
        'nav_contact' => [
            'en' => 'Contact',
            'ar' => 'اتصل بنا',
            'fr' => 'Contact',
            'de' => 'Kontakt',
            'zh' => '联系我们',
        ],
        'nav_book_now' => [
            'en' => 'Book Now',
            'ar' => 'احجز الآن',
            'fr' => 'Réserver',
            'de' => 'Jetzt buchen',
            'zh' => '立即预订',
        ],
        'best_rate_guarantee' => [
            'en' => 'Best Rate Direct Guarantee',
            'ar' => 'ضمان أفضل سعر مباشر',
            'fr' => 'Garantie du meilleur tarif direct',
            'de' => 'Bester Direktpreis garantiert',
            'zh' => '官方直订最优价格保障',
        ],

        // Hero & Search
        'hero_eyebrow' => [
            'en' => 'Serviced Hotel Apartments in Luxor',
            'ar' => 'شقق وأجنحة فندقية مفروشة بالأقصر',
            'fr' => 'Appartements d\'hôtel avec services à Louxor',
            'de' => 'Serviced Hotel Apartments in Luxor',
            'zh' => '卢克索高品质酒店式服务公寓',
        ],
        'hero_title' => [
            'en' => 'Elegant hotel apartments designed for peaceful stays in Luxor.',
            'ar' => 'شقق وأجنحة فندقية راقية مصممة لإقامة هادئة ومريحة في الأقصر.',
            'fr' => 'Des appartements d\'hôtel élégants pour des séjours paisibles à Louxor.',
            'de' => 'Elegante Hotelapartments für ruhige und stilvolle Aufenthalte in Luxor.',
            'zh' => '专为在卢克索享受宁静与舒适住宿而设计的优雅酒店式公寓。',
        ],
        'hero_desc' => [
            'en' => 'Stay close to Luxor’s timeless heritage with modern comfort, curated services, spacious rooms and a welcoming local team.',
            'ar' => 'أقم بالقرب من معالم الأقصر الخالدة مع أحدث وسائل الراحة والخدمات المتميزة والغرف الفسيحة مع فريق ضيافة محلي ودود.',
            'fr' => 'Séjournez à proximité du patrimoine de Louxor avec confort moderne, services soignés et une équipe chaleureuse.',
            'de' => 'Erleben Sie Luxors zeitloses Erbe mit modernem Komfort, erstklassigem Service und herzlicher Gastfreundschaft.',
            'zh' => '毗邻卢克索永恒的历史遗产，尽享现代舒适、精致服务与温馨热情的款待。',
        ],
        'field_destination' => [
            'en' => 'Destination',
            'ar' => 'الوجهة',
            'fr' => 'Destination',
            'de' => 'Reiseziel',
            'zh' => '目的地',
        ],
        'field_stay_dates' => [
            'en' => 'Stay Dates',
            'ar' => 'تواريخ الإقامة',
            'fr' => 'Dates de séjour',
            'de' => 'Aufenthaltsdaten',
            'zh' => '入住日期',
        ],
        'field_adults' => [
            'en' => 'Adults',
            'ar' => 'بالغين',
            'fr' => 'Adultes',
            'de' => 'Erwachsene',
            'zh' => '成人',
        ],
        'field_children' => [
            'en' => 'Children',
            'ar' => 'أطفال',
            'fr' => 'Enfants',
            'de' => 'Kinder',
            'zh' => '儿童',
        ],
        'btn_search' => [
            'en' => 'Search Availability',
            'ar' => 'بحث عن الإتاحة',
            'fr' => 'Vérifier disponibilité',
            'de' => 'Verfügbarkeit prüfen',
            'zh' => '查询空房',
        ],

        // Sections (Home & Subpages)
        'featured_kicker' => [
            'en' => 'Signature Stays',
            'ar' => 'إقامات سيجنتشر المميزة',
            'fr' => 'Séjours Signature',
            'de' => 'Signature Aufenthalte',
            'zh' => '臻选奢华套房',
        ],
        'featured_apartments_title' => [
            'en' => 'Featured hotel apartments',
            'ar' => 'أبرز الشقق والأجنحة الفندقية',
            'fr' => 'Nos appartements en vedette',
            'de' => 'Ausgewählte Hotelapartments',
            'zh' => '精选酒店式公寓',
        ],
        'featured_apartments_desc' => [
            'en' => 'Choose from comfortable serviced apartments with flexible booking, family-friendly layouts and essential amenities.',
            'ar' => 'اختر من بين شقق فندقية مخدومة مع حجز مرن، وتقسيمات مناسبة للعائلات وأرقى سبل الراحة.',
            'fr' => 'Choisissez parmi des appartements avec services, adaptés aux familles et dotés d\'équipements de qualité.',
            'de' => 'Wählen Sie aus komfortablen Apartments mit flexibler Buchung und bester Ausstattung.',
            'zh' => '精选设施完备的舒适服务式公寓，适合家庭出游，提供灵活预订与贴心礼遇。',
        ],
        'services_kicker' => [
            'en' => 'Apartment services',
            'ar' => 'الخدمات والمرافق الفندقية',
            'fr' => 'Services hôteliers',
            'de' => 'Apartment-Services',
            'zh' => '公寓专属服务',
        ],
        'services_title' => [
            'en' => 'Comfort services for every stay',
            'ar' => 'خدمات راحة متكاملة لكل إقامة',
            'fr' => 'Des services pensés pour votre confort',
            'de' => 'Komfortservices für jeden Aufenthalt',
            'zh' => '为每次入住提供贴心舒适的服务',
        ],
        'services_desc' => [
            'en' => 'Thoughtful hospitality, high-speed Wi-Fi, daily care and bespoke concierge support tailored for your Luxor journey.',
            'ar' => 'ضيافة متميزة، إنترنت فائق السرعة، عناية يومية، ودعم استقبال مخصص لرحلتك في الأقصر.',
            'fr' => 'Hospitalité attentionnée, Wi-Fi haut débit, entretien quotidien et assistance conciergerie sur mesure.',
            'de' => 'Herzliche Gastfreundschaft, Highspeed-WLAN, tägliche Pflege und persönlicher Concierge-Service.',
            'zh' => '贴心的待客之道、高速 Wi-Fi、每日客房服务和量身定制的卢克索礼宾支持。',
        ],
        'gallery_kicker' => [
            'en' => 'Photo gallery',
            'ar' => 'معرض الصور',
            'fr' => 'Galerie photos',
            'de' => 'Fotogalerie',
            'zh' => '酒店实景图集',
        ],
        'gallery_title' => [
            'en' => 'Explore the atmosphere',
            'ar' => 'استكشف الأجواء الهادئة',
            'fr' => 'Découvrez l\'atmosphère',
            'de' => 'Entdecken Sie die Atmosphäre',
            'zh' => '探索优雅环境与氛围',
        ],
        'gallery_desc' => [
            'en' => 'A visual preview of the comfort, details and atmosphere of Signature House Luxor.',
            'ar' => 'جولة مرئية للتفاصيل الفاخرة والراحة وأجواء الضيافة في سيجنتشر هاوس الأقصر.',
            'fr' => 'Un aperçu visuel du confort, des détails et de l\'atmosphère de Signature House Louxor.',
            'de' => 'Ein visueller Einblick in Komfort, Details und Ambiente des Signature House Luxor.',
            'zh' => '直观领略 Signature House Luxor 的舒适设施、精致细节与独特氛围。',
        ],
        'btn_view_gallery' => [
            'en' => 'View Gallery',
            'ar' => 'عرض المعرض',
            'fr' => 'Voir la galerie',
            'de' => 'Galerie ansehen',
            'zh' => '查看图集',
        ],
        'blog_kicker' => [
            'en' => 'Luxor travel notes',
            'ar' => 'مذكرات السفر في الأقصر',
            'fr' => 'Notes de voyage à Louxor',
            'de' => 'Luxor Reisetipps',
            'zh' => '卢克索旅行指南',
        ],
        'blog_title' => [
            'en' => 'Helpful articles for guests',
            'ar' => 'مقالات ونصائح مفيدة للنزلاء',
            'fr' => 'Articles utiles pour nos hôtes',
            'de' => 'Hilfreiche Artikel für Gäste',
            'zh' => '实用旅居指南与文章',
        ],
        'blog_desc' => [
            'en' => 'Helpful articles for guests planning a smooth and comfortable stay.',
            'ar' => 'مقالات وإرشادات مختارة للنزلاء لتخطيط إقامة مريحة وممتعة في الأقصر.',
            'fr' => 'Des guides et conseils pratiques pour planifier un séjour serein et agréable.',
            'de' => 'Nützliche Artikel für Gäste zur Planung eines entspannten Aufenthalts.',
            'zh' => '为计划顺畅舒适旅程的宾客提供实用建议与攻略。',
        ],
        'btn_read_blog' => [
            'en' => 'Read Blog',
            'ar' => 'تصفح المدونة',
            'fr' => 'Lire le blog',
            'de' => 'Blog lesen',
            'zh' => '阅读博客',
        ],
        'read_article' => [
            'en' => 'Read article',
            'ar' => 'اقرأ المقال',
            'fr' => 'Lire l\'article',
            'de' => 'Artikel lesen',
            'zh' => '阅读全文',
        ],

        // Cards & Booking Modal
        'from_label' => [
            'en' => 'From',
            'ar' => 'ابتداءً من',
            'fr' => 'À partir de',
            'de' => 'Ab',
            'zh' => '起价',
        ],
        'per_night' => [
            'en' => 'night',
            'ar' => 'ليلة',
            'fr' => 'nuit',
            'de' => 'Nacht',
            'zh' => '晚',
        ],
        'book_on_request' => [
            'en' => 'Book on request',
            'ar' => 'الحجز عند الطلب',
            'fr' => 'Réservation sur demande',
            'de' => 'Auf Anfrage buchbar',
            'zh' => '按需预订',
        ],
        'price_on_request' => [
            'en' => 'Price on request',
            'ar' => 'السعر عند الطلب',
            'fr' => 'Prix sur demande',
            'de' => 'Preis auf Anfrage',
            'zh' => '价格面议',
        ],
        'adults_label' => [
            'en' => 'Adults',
            'ar' => 'بالغين',
            'fr' => 'Adultes',
            'de' => 'Erwachsene',
            'zh' => '成人',
        ],
        'children_label' => [
            'en' => 'Children',
            'ar' => 'أطفال',
            'fr' => 'Enfants',
            'de' => 'Kinder',
            'zh' => '儿童',
        ],
        'infants_label' => [
            'en' => 'Infants',
            'ar' => 'رضع',
            'fr' => 'Bébés',
            'de' => 'Kleinkinder',
            'zh' => '婴儿',
        ],
        'btn_view_details' => [
            'en' => 'View details',
            'ar' => 'عرض التفاصيل',
            'fr' => 'Voir détails',
            'de' => 'Details anzeigen',
            'zh' => '查看详情',
        ],
        'btn_book_this' => [
            'en' => 'Book Now',
            'ar' => 'احجز الآن',
            'fr' => 'Réserver',
            'de' => 'Jetzt buchen',
            'zh' => '立即预订',
        ],
        'available_apartments' => [
            'en' => 'Available Apartments',
            'ar' => 'الشقق المتاحة',
            'fr' => 'Appartements disponibles',
            'de' => 'Verfügbare Apartments',
            'zh' => '可选空房列表',
        ],
        'no_search_results' => [
            'en' => 'No apartments matched your search. Try changing the number of guests or search text.',
            'ar' => 'لم تطابق أي شقة بحثك. حاول تعديل عدد النزلاء أو نص البحث.',
            'fr' => 'Aucun appartement ne correspond à votre recherche.',
            'de' => 'Keine Apartments entsprechen Ihrer Suche.',
            'zh' => '没有符合搜索条件的公寓，请尝试更改入住人数。',
        ],

        // Subpages Heroes
        'apartments_page_title' => [
            'en' => 'Hotel Apartments',
            'ar' => 'الشقق والأجنحة الفندقية',
            'fr' => 'Appartements hôteliers',
            'de' => 'Hotelapartments',
            'zh' => '酒店式公寓',
        ],
        'apartments_page_desc' => [
            'en' => 'Browse our serviced apartments and choose the unit that fits your stay.',
            'ar' => 'تصفح شققنا الفندقية المخدومة واختر الوحدة الأنسب لإقامتك في الأقصر.',
            'fr' => 'Parcourez nos appartements avec services et choisissez celui qui convient à votre séjour.',
            'de' => 'Durchsuchen Sie unsere Serviced Apartments und wählen Sie die passende Einheit.',
            'zh' => '浏览我们的服务式公寓，选择最适合您下榻的房型。',
        ],
        'gallery_page_sub' => [
            'en' => 'Browse apartment photos, interiors and guest spaces.',
            'ar' => 'تصفح صور الشقق، الديكورات الداخلية، ومرافق الضيوف.',
            'fr' => 'Parcourez les photos des appartements, intérieurs et espaces communs.',
            'de' => 'Entdecken Sie Fotos der Apartments, Innenräume und Gästebereiche.',
            'zh' => '浏览公寓照片、室内装潢及公共休憩空间。',
        ],
        'gallery_sub_title' => [
            'en' => 'Beautiful spaces, clear details',
            'ar' => 'مساحات أنيقة وتفاصيل واضحة',
            'fr' => 'Beaux espaces, détails soignés',
            'de' => 'Schöne Räume, klare Details',
            'zh' => '雅致空间，尽显细节之美',
        ],
        'gallery_sub_desc' => [
            'en' => 'Click any photo to view it in a large lightbox preview.',
            'ar' => 'اضغط على أي صورة لمعاينتها بحجم كامل.',
            'fr' => 'Cliquez sur une photo pour l\'afficher en plein écran.',
            'de' => 'Klicken Sie auf ein Foto für eine vergrößerte Ansicht.',
            'zh' => '点击任意图片即可大图预览。',
        ],
        'faq_page_title' => [
            'en' => 'Frequently Asked Questions',
            'ar' => 'الأسئلة الشائعة',
            'fr' => 'Foire aux questions',
            'de' => 'Häufig gestellte Fragen',
            'zh' => '常见问题解答',
        ],
        'faq_page_desc' => [
            'en' => 'Answers about booking, prices, check-in and apartment services.',
            'ar' => 'إجابات شاملة حول الحجز، الأسعار، تسجيل الوصول، والخدمات الفندقية.',
            'fr' => 'Réponses sur les réservations, tarifs, arrivées et services.',
            'de' => 'Antworten zu Buchung, Preisen, Check-in und Services.',
            'zh' => '关于预订、价格、入住办理及公寓服务的解答。',
        ],
        'blog_page_desc' => [
            'en' => 'Guides and notes for a better stay in Luxor.',
            'ar' => 'أدلة وملاحظات تساعدك في قضاء إقامة رائعة في الأقصر.',
            'fr' => 'Guides et conseils pour un meilleur séjour à Louxor.',
            'de' => 'Reiseführer und Tipps für einen besseren Aufenthalt in Luxor.',
            'zh' => '助您在卢克索享受美好假期的旅居指南。',
        ],

        // Location & Maps
        'location_kicker' => [
            'en' => 'Prime Luxor Location',
            'ar' => 'موقع استراتيجي بقلب الأقصر',
            'fr' => 'Emplacement privilégié à Louxor',
            'de' => 'Beste Lage in Luxor',
            'zh' => '卢克索优越核心地理位置',
        ],
        'location_title' => [
            'en' => 'Find Signature House on the Map',
            'ar' => 'موقع سيجنتشر هاوس على الخريطة',
            'fr' => 'Trouvez Signature House sur la carte',
            'de' => 'Signature House auf der Karte finden',
            'zh' => '在地图上查看 Signature House',
        ],
        'location_desc' => [
            'en' => 'Peacefully situated in Gazirat Al Awameyah, minutes away from the Nile corniche, iconic Luxor Temple, and world-renowned historical sites.',
            'ar' => 'موقع هادئ ومميز في جزيرة العوامية، على بُعد دقائق من كورنيش النيل ومعبد الأقصر والمعالم التاريخية العالمية.',
            'fr' => 'Idéalement situé à Gazirat Al Awameyah, à quelques minutes de la corniche du Nil et des temples de Louxor.',
            'de' => 'Ruhig gelegen in Gazirat Al Awameyah, nur wenige Minuten von der Nil-Promenade und den Tempeln entfernt.',
            'zh' => '坐落于风景秀丽的阿瓦米亚岛，距离尼罗河滨河大道和卢克索神庙仅数分钟路程。',
        ],
        'how_to_reach' => [
            'en' => 'How to Reach Us',
            'ar' => 'كيفية الوصول إلينا',
            'fr' => 'Comment nous rejoindre',
            'de' => 'Anreise & Lage',
            'zh' => '如何到达',
        ],
        'nile_corniche' => [
            'en' => 'Nile River Corniche',
            'ar' => 'كورنيش نهر النيل',
            'fr' => 'Corniche du Nil',
            'de' => 'Nil-Uferpromenade',
            'zh' => '尼罗河滨河大道',
        ],
        'nile_time' => [
            'en' => '5 minutes walking distance',
            'ar' => '5 دقائق سيراً على الأقدام',
            'fr' => '5 minutes à pied',
            'de' => '5 Minuten zu Fuß',
            'zh' => '步行仅需5分钟',
        ],
        'luxor_temple' => [
            'en' => 'Luxor Temple & Downtown',
            'ar' => 'معبد الأقصر ووسط المدينة',
            'fr' => 'Temple de Louxor et centre-ville',
            'de' => 'Luxor-Tempel & Stadtzentrum',
            'zh' => '卢克索神庙与市中心',
        ],
        'luxor_temple_time' => [
            'en' => '8-10 minutes drive',
            'ar' => '8-10 دقائق بالسيارة',
            'fr' => '8 à 10 minutes en voiture',
            'de' => '8-10 Minuten mit dem Auto',
            'zh' => '车程仅8-10分钟',
        ],
        'karnak_temple' => [
            'en' => 'Karnak Temple Complex',
            'ar' => 'مجمع معابد الكرنك',
            'fr' => 'Complexe du temple de Karnak',
            'de' => 'Karnak-Tempelkomplex',
            'zh' => '卡纳克神庙群',
        ],
        'karnak_time' => [
            'en' => '15 minutes drive',
            'ar' => '15 دقيقة بالسيارة',
            'fr' => '15 minutes en voiture',
            'de' => '15 Minuten mit dem Auto',
            'zh' => '车程约15分钟',
        ],
        'airport_title' => [
            'en' => 'Luxor International Airport (LXR)',
            'ar' => 'مطار الأقصر الدولي (LXR)',
            'fr' => 'Aéroport international de Louxor (LXR)',
            'de' => 'Internationaler Flughafen Luxor (LXR)',
            'zh' => '卢克索国际机场 (LXR)',
        ],
        'airport_time' => [
            'en' => '18-20 minutes by private transfer',
            'ar' => '18-20 دقيقة بالسيارة الخاصة',
            'fr' => '18 à 20 minutes en transfert privé',
            'de' => '18-20 Minuten privater Transfer',
            'zh' => '专车接送约18-20分钟',
        ],
        'btn_open_google_maps' => [
            'en' => 'Open in Google Maps',
            'ar' => 'فتح في خرائط جوجل',
            'fr' => 'Ouvrir dans Google Maps',
            'de' => 'In Google Maps öffnen',
            'zh' => '在 Google 地图中打开',
        ],
        'btn_airport_pickup' => [
            'en' => 'Request Airport Pickup',
            'ar' => 'طلب خدمة الاستقبال من المطار',
            'fr' => 'Demander un transfert aéroport',
            'de' => 'Flughafentransfer anfragen',
            'zh' => '预约机场接送服务',
        ],

        // Footer & WhatsApp
        'footer_about' => [
            'en' => 'Elegant serviced apartments in Luxor with modern amenities, warm hospitality and flexible booking options.',
            'ar' => 'شقق وأجنحة فندقية راقية في الأقصر مع أحدث المرافق وضيافة دافئة وخيارات حجز مرنة.',
            'fr' => 'Appartements de luxe avec services au cœur de Louxor, hospitalité chaleureuse et réservation flexible.',
            'de' => 'Elegante Serviced Apartments in Luxor mit moderner Ausstattung, herzlicher Gastfreundschaft und flexibler Buchung.',
            'zh' => '位于卢克索的高品质服务式公寓，提供现代设施、热情款待与灵活预订。',
        ],
        'footer_badge_rate' => [
            'en' => 'Best Rate Guarantee',
            'ar' => 'ضمان أفضل سعر',
            'fr' => 'Meilleur tarif garanti',
            'de' => 'Bestpreisgarantie',
            'zh' => '最优价格保障',
        ],
        'footer_badge_care' => [
            'en' => '24/7 Guest Care',
            'ar' => 'خدمة النزلاء 24/7',
            'fr' => 'Assistance 24h/24',
            'de' => '24/7 Gästeservice',
            'zh' => '全天候宾客服务',
        ],
        'footer_badge_nile' => [
            'en' => 'Nile View Stays',
            'ar' => 'إقامات مطلة على النيل',
            'fr' => 'Séjours vue sur le Nil',
            'de' => 'Aufenthalte mit Nilblick',
            'zh' => '尼罗河景观住宿',
        ],
        'footer_quick_links' => [
            'en' => 'Quick Links',
            'ar' => 'روابط سريعة',
            'fr' => 'Liens rapides',
            'de' => 'Schnellzugriff',
            'zh' => '快速链接',
        ],
        'footer_accommodations' => [
            'en' => 'Accommodations',
            'ar' => 'الإقامات الفندقية',
            'fr' => 'Hébergements',
            'de' => 'Unterkünfte',
            'zh' => '住宿房型',
        ],
        'footer_contact_loc' => [
            'en' => 'Contact & Location',
            'ar' => 'العنوان والاتصال',
            'fr' => 'Contact et localisation',
            'de' => 'Kontakt & Anreise',
            'zh' => '联系与位置',
        ],
        'whatsapp_direct' => [
            'en' => 'WhatsApp Direct',
            'ar' => 'واتساب مباشر',
            'fr' => 'WhatsApp Direct',
            'de' => 'WhatsApp Direkt',
            'zh' => 'WhatsApp 直联',
        ],
        'whatsapp_chat' => [
            'en' => 'Chat with us',
            'ar' => 'تحدث معنا الآن',
            'fr' => 'Discutez avec nous',
            'de' => 'Chatten Sie mit uns',
            'zh' => '在线咨询',
        ],
        'ssl_protected' => [
            'en' => 'SSL Encrypted & Protected Booking · Luxor, Egypt',
            'ar' => 'حجز مشفر وآمن بتقنية SSL · الأقصر، مصر',
            'fr' => 'Réservation sécurisée SSL · Louxor, Égypte',
            'de' => 'SSL-verschlüsselte Buchung · Luxor, Ägypten',
            'zh' => 'SSL 加密安全预订 · 埃及卢克索',
        ],
        'footer_rights' => [
            'en' => 'All rights reserved.',
            'ar' => 'جميع الحقوق محفوظة.',
            'fr' => 'Tous droits réservés.',
            'de' => 'Alle Rechte vorbehalten.',
            'zh' => '版权所有。',
        ],
        'theme_toggle' => [
            'en' => 'Toggle Dark / Light Mode',
            'ar' => 'تبديل الوضع الليلي / الفاتح',
            'fr' => 'Basculer mode clair / sombre',
            'de' => 'Dunkel- / Hellmodus wechseln',
            'zh' => '切换深色/浅色模式',
        ],
    ];
}

/**
 * Translate helper function
 */
function t(string $key, array $replace = []): string
{
    $lang = current_lang();
    $catalog = translations_catalog();

    if (isset($catalog[$key][$lang])) {
        $text = $catalog[$key][$lang];
    } elseif (isset($catalog[$key]['en'])) {
        $text = $catalog[$key]['en'];
    } else {
        $text = $key;
    }

    if (!empty($replace)) {
        foreach ($replace as $placeholder => $value) {
            $text = str_replace(':' . $placeholder, (string) $value, $text);
        }
    }

    return $text;
}

/**
 * Dynamic localization for apartment titles and short descriptions stored in SQLite
 */
function t_apt(array $apartment, string $field = 'title'): string
{
    $lang = current_lang();
    $raw = (string) ($apartment[$field] ?? '');
    if ($lang === 'en' || $raw === '') {
        return $raw;
    }

    $slug = (string) ($apartment['slug'] ?? '');
    $map = [
        'deluxe-apartment' => [
            'title' => ['ar' => 'شقة ديلوكس الفندقية', 'fr' => 'Appartement Deluxe', 'de' => 'Deluxe-Apartment', 'zh' => '豪华公寓'],
            'short_description' => ['ar' => 'شقة فندقية راقية مخدومة للأزواج والإقامات الهادئة.', 'fr' => 'Un appartement élégant avec services pour couples et courts séjours.', 'de' => 'Ein stilvolles Serviced Apartment für Paare und erholsame Aufenthalte.', 'zh' => '专为情侣及短途奢华度假打造的精致服务式公寓。'],
        ],
        'family-apartment' => [
            'title' => ['ar' => 'الشقة العائلية الواسعة', 'fr' => 'Appartement Familial', 'de' => 'Familien-Apartment', 'zh' => '家庭宽敞套房'],
            'short_description' => ['ar' => 'خيار فسيح ومريح للعائلات التي تبحث عن الخصوصية والرحابة.', 'fr' => 'Un choix spacieux pour les familles recherchant confort et intimité.', 'de' => 'Geräumige Wahl für Familien mit Komfort und Privatsphäre.', 'zh' => '专为注重舒适与私密空间的家庭打造的宽敞套房。'],
        ],
        'nile-view-apartment' => [
            'title' => ['ar' => 'شقة مطلة على النيل', 'fr' => 'Appartement Vue Nil', 'de' => 'Apartment mit Nilblick', 'zh' => '尼罗河景观公寓'],
            'short_description' => ['ar' => 'تجربة إقامة هادئة بأجواء الأقصر الساحرة وإطلالة مميزة.', 'fr' => 'Une expérience paisible dans une atmosphère authentique de Louxor.', 'de' => 'Ein ruhiges Wohnerlebnis mit besonderer Luxor-Atmosphäre.', 'zh' => '尽享卢克索独特韵味的宁静河景公寓体验。'],
        ],
        'superior-studio' => [
            'title' => ['ar' => 'ستوديو سوبيريور أنيق', 'fr' => 'Studio Supérieur', 'de' => 'Superior Studio', 'zh' => '高级单间公寓'],
            'short_description' => ['ar' => 'ستوديو ذكي ومريح للمسافرين الأفراد والإقامات العملية.', 'fr' => 'Un studio moderne et astucieux pour voyageurs solo.', 'de' => 'Ein smartes Studio für Alleinreisende und komfortable Kurzaufenthalte.', 'zh' => '专为独行旅客与高效出行打造的现代舒适单间公寓。'],
        ],
        'executive-apartment' => [
            'title' => ['ar' => 'الشقة التنفيذية الفاخرة', 'fr' => 'Appartement Exécutif', 'de' => 'Executive-Apartment', 'zh' => '行政尊享套房'],
            'short_description' => ['ar' => 'شقة متميزة بمساحة إضافية ورفاهية عالية للضيوف المميزين.', 'fr' => 'Un appartement haut de gamme pour ceux qui apprécient l\'espace.', 'de' => 'Ein Premium-Apartment für Gäste, die Raum und Komfort schätzen.', 'zh' => '专为追求宽敞空间与品质体验的宾客打造的高端套房。'],
        ],
        'comfort-suite' => [
            'title' => ['ar' => 'جناح كومفورت المريح', 'fr' => 'Suite Confort', 'de' => 'Komfort-Suite', 'zh' => '温馨舒适套房'],
            'short_description' => ['ar' => 'جناح دافئ بتصميم أنيق وخيارات حجز مرنة ومريحة.', 'fr' => 'Une suite chaleureuse au design soigné et réservation flexible.', 'de' => 'Eine gemütliche Suite mit warmem Design und einfacher Buchung.', 'zh' => '设计温馨雅致、预订灵活便捷的舒适套房。'],
        ],
    ];

    return $map[$slug][$field][$lang] ?? $raw;
}
