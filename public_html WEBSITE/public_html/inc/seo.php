<?php

declare(strict_types=1);

/** Shared, context-aware metadata for the public pages only. */
function seo_canonical_url(): string
{
    $path = trim(current_path(), '/');

    return $path === '' ? url() : url($path . '/');
}

function seo_meta_for_page(array $meta, array $context): array
{
    $title = trim((string) ($meta['title'] ?? ''));
    $description = trim((string) ($meta['description'] ?? ''));
    $siteName = setting('site_name', 'Signature House Luxor');
    $route = trim(current_path(), '/');
    $apartment = $context['apartment'] ?? null;
    $post = $context['post'] ?? null;

    if (is_array($apartment)) {
        $title = trim((string) ($apartment['seo_title'] ?: $apartment['title'] . ' | ' . $siteName));
        $description = trim((string) ($apartment['seo_description'] ?: $apartment['short_description']));
    } elseif (is_array($post)) {
        $title = trim((string) ($post['seo_title'] ?: $post['title'] . ' | ' . $siteName));
        $description = trim((string) ($post['seo_description'] ?: $post['excerpt']));
    }

    if ($title === '') {
        $title = $siteName;
    }

    if ($description === '') {
        $description = setting('site_seo_description', 'Serviced apartments in Luxor.');
    }

    $image = asset('images/signaturehouseluxor.webp');

    if (is_array($apartment) && !empty($apartment['main_image'])) {
        $image = upload_url($apartment['main_image']);
    } elseif (is_array($post) && !empty($post['image'])) {
        $image = upload_url($post['image']);
    }

    return [
        'title' => $title,
        'description' => $description,
        'image' => $image,
        'canonical' => seo_canonical_url(),
        'type' => is_array($post) ? 'article' : 'website',
        'route' => $route,
        'published_at' => is_array($post) ? ($post['published_at'] ?? '') : '',
    ];
}

function seo_breadcrumbs(string $route, array $context): array
{
    $items = [['name' => 'Home', 'url' => url()]];
    $listingLabels = [
        'apartment' => 'Apartments',
        'blog' => 'Blog',
        'gallery' => 'Gallery',
        'faq' => 'FAQ',
        'contact-us' => 'Contact',
        'booking' => 'Book Now',
    ];

    if ($route === '') {
        return $items;
    }

    $parts = explode('/', $route);
    $section = $parts[0];

    if (isset($listingLabels[$section])) {
        $items[] = [
            'name' => $listingLabels[$section],
            'url' => url($section . '/'),
        ];
    }

    if ($section === 'apartment' && isset($parts[1], $context['apartment'])) {
        $items[] = [
            'name' => $context['apartment']['title'],
            'url' => url($route . '/'),
        ];
    } elseif ($section === 'blog' && isset($parts[1], $context['post'])) {
        $items[] = [
            'name' => $context['post']['title'],
            'url' => url($route . '/'),
        ];
    }

    return $items;
}

function seo_structured_data(array $page, array $context): array
{
    $siteName = setting('site_name', 'Signature House Luxor');
    $siteUrl = url();
    $route = $page['route'];
    $graph = [];
    $socialLinks = [];

    foreach (['facebook', 'instagram', 'twitter', 'youtube', 'linkedin', 'tiktok', 'tripadvisor', 'booking'] as $network) {
        $socialUrl = trim(setting('social_' . $network));

        if (filter_var($socialUrl, FILTER_VALIDATE_URL)) {
            $socialLinks[] = $socialUrl;
        }
    }

    $business = [
        '@type' => 'LodgingBusiness',
        '@id' => $siteUrl . '#business',
        'name' => $siteName,
        'url' => $siteUrl,
        'image' => asset('images/signaturehouseluxor.webp'),
        'description' => setting('site_seo_description'),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => setting('site_address'),
            'addressLocality' => 'Luxor',
            'addressCountry' => 'EG',
        ],
    ];

    if (setting('site_phone') !== '') {
        $business['telephone'] = setting('site_phone');
    }

    if (setting('site_email') !== '') {
        $business['email'] = setting('site_email');
    }

    if ($socialLinks) {
        $business['sameAs'] = $socialLinks;
    }

    $graph[] = $business;
    $graph[] = [
        '@type' => 'WebSite',
        '@id' => $siteUrl . '#website',
        'name' => $siteName,
        'url' => $siteUrl,
        'publisher' => ['@id' => $siteUrl . '#business'],
        'inLanguage' => 'en',
    ];

    $pageType = 'WebPage';

    if (in_array($route, ['apartment', 'blog'], true)) {
        $pageType = 'CollectionPage';
    } elseif ($route === 'gallery') {
        $pageType = 'ImageGallery';
    } elseif ($route === 'faq') {
        $pageType = 'FAQPage';
    } elseif ($route === 'contact-us') {
        $pageType = 'ContactPage';
    }

    $webPage = [
        '@type' => $pageType,
        '@id' => $page['canonical'] . '#webpage',
        'url' => $page['canonical'],
        'name' => $page['title'],
        'description' => $page['description'],
        'isPartOf' => ['@id' => $siteUrl . '#website'],
        'inLanguage' => 'en',
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $page['image']],
    ];

    $breadcrumbs = seo_breadcrumbs($route, $context);

    if (count($breadcrumbs) > 1) {
        $webPage['breadcrumb'] = ['@id' => $page['canonical'] . '#breadcrumbs'];
        $graph[] = [
            '@type' => 'BreadcrumbList',
            '@id' => $page['canonical'] . '#breadcrumbs',
            'itemListElement' => array_map(
                static fn (array $item, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'item' => $item['url'],
                ],
                $breadcrumbs,
                array_keys($breadcrumbs)
            ),
        ];
    }

    if ($route === 'faq') {
        $faqs = $context['faqs'] ?? [];
        $webPage['mainEntity'] = [];

        foreach ($faqs as $faq) {
            $webPage['mainEntity'][] = [
                '@type' => 'Question',
                'name' => trim(strip_tags($faq['question'])),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => trim(strip_tags(html_entity_decode($faq['answer'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
                ],
            ];
        }
    }

    if ($route === 'gallery') {
        $images = [];

        foreach (($context['gallery'] ?? []) as $item) {
            if (empty($item['image'])) {
                continue;
            }

            $images[] = [
                '@type' => 'ImageObject',
                'contentUrl' => upload_url($item['image']),
                'name' => $item['title'] ?: $siteName,
            ];
        }

        if ($images) {
            $webPage['associatedMedia'] = $images;
        }
    }

    $graph[] = $webPage;

    if (isset($context['apartment']) && is_array($context['apartment'])) {
        $apartment = $context['apartment'];
        $entity = [
            '@type' => 'Apartment',
            '@id' => $page['canonical'] . '#apartment',
            'name' => $apartment['title'],
            'description' => trim(strip_tags($apartment['description'] ?: $apartment['short_description'])),
            'url' => $page['canonical'],
            'image' => $page['image'],
            'containedInPlace' => ['@id' => $siteUrl . '#business'],
        ];

        if ((int) $apartment['show_price'] === 1 && (float) $apartment['price_per_night'] > 0) {
            $entity['offers'] = [
                '@type' => 'Offer',
                'price' => number_format((float) $apartment['price_per_night'], 2, '.', ''),
                'priceCurrency' => 'USD',
                'url' => url('booking/'),
                'description' => 'Indicative nightly rate; final amount varies by guests and dates.',
            ];
        }

        $graph[] = $entity;
    }

    if (isset($context['post']) && is_array($context['post'])) {
        $post = $context['post'];
        $article = [
            '@type' => 'BlogPosting',
            '@id' => $page['canonical'] . '#article',
            'headline' => $post['title'],
            'description' => $page['description'],
            'image' => $page['image'],
            'mainEntityOfPage' => ['@id' => $page['canonical'] . '#webpage'],
            'author' => ['@id' => $siteUrl . '#business'],
            'publisher' => ['@id' => $siteUrl . '#business'],
        ];

        if (!empty($post['published_at'])) {
            $article['datePublished'] = date(DATE_ATOM, strtotime($post['published_at']));
        }

        $graph[] = $article;
    }

    if ($route === 'apartment' || $route === 'blog') {
        $isApartmentListing = $route === 'apartment';
        $collection = $context[$isApartmentListing ? 'apartments' : 'posts'] ?? [];
        $listing = [];

        foreach ($collection as $index => $item) {
            $listing[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['title'],
                'url' => url($route . '/' . $item['slug'] . '/'),
            ];
        }

        if ($listing) {
            $graph[] = [
                '@type' => 'ItemList',
                'itemListElement' => $listing,
            ];
        }
    }

    return [
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ];
}
