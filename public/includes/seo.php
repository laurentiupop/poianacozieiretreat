<?php

declare(strict_types=1);

/**
 * Server-side SEO for crawlers (injected into SPA shell before JS runs).
 * Keep copy aligned with src/seo.js.
 */

const PCR_SEO_ORIGIN = 'https://poianacozieiretreat.ro';
const PCR_SEO_SITE = 'Poiana Coziei Retreat';

/**
 * @return array<string, array<string, mixed>>
 */
function pcr_seo_pages(): array
{
    return [
        'home' => [
            'path' => '/',
            'title' => [
                'ro' => 'Poiana Coziei Retreat | Cazare Cozia — Casa Hobbit, Casa din Piatră',
                'en' => 'Poiana Coziei Retreat | Cozia Stay — Hobbit House & Stone House',
            ],
            'description' => [
                'ro' => 'Cazare în Poiana, Parcul Național Cozia: Căsuța de Hobbit (casa hobbit / hobbit house), Casa din Piatră și Căsuța din Poiană. Rezervă un refugiu la munte în Vâlcea.',
                'en' => 'Stay in Poiana, Cozia National Park: Căsuța de Hobbit (hobbit house), Casa din Piatră and Căsuța din Poiană. Book a mountain retreat in Vâlcea, Romania.',
            ],
            'image' => '/media/casa-din-piatra/exterior-day.jpg',
        ],
        'stay/casa-din-piatra' => [
            'path' => '/stay/casa-din-piatra',
            'name' => 'Casa din Piatră',
            'title' => [
                'ro' => 'Casa din Piatră | Cazare Poiana Cozia — Poiana Coziei Retreat',
                'en' => 'Casa din Piatră | Poiana Cozia Stay — Poiana Coziei Retreat',
            ],
            'description' => [
                'ro' => 'Casa din Piatră în Poiana, Parcul Național Cozia — cazare spațioasă cu șemineu, terasă și priveliște de munte. Rezervă la Poiana Coziei Retreat.',
                'en' => 'Casa din Piatră in Poiana, Cozia National Park — spacious mountain stay with fireplace, terrace and views. Book at Poiana Coziei Retreat.',
            ],
            'image' => '/media/casa-din-piatra/exterior-day.jpg',
        ],
        'stay/casuta-din-poiana' => [
            'path' => '/stay/casuta-din-poiana',
            'name' => 'Căsuța din Poiană',
            'title' => [
                'ro' => 'Căsuța din Poiană | Cazare Cozia — Poiana Coziei Retreat',
                'en' => 'Căsuța din Poiană | Cozia Cottage — Poiana Coziei Retreat',
            ],
            'description' => [
                'ro' => 'Căsuța din Poiană — cazare intimă în Poiana, județul Vâlcea, în Parcul Național Cozia. Ideală pentru cupluri și familii mici.',
                'en' => 'Căsuța din Poiană — intimate cottage in Poiana, Vâlcea, Cozia National Park. Ideal for couples and small families.',
            ],
            'image' => '/media/casuta-din-poiana/exterior-day.jpg',
        ],
        'stay/casuta-de-hobbit' => [
            'path' => '/stay/casuta-de-hobbit',
            'name' => 'Căsuța de Hobbit',
            'title' => [
                'ro' => 'Căsuța de Hobbit | Casa Hobbit Poiana Cozia — Hobbit House România',
                'en' => 'Căsuța de Hobbit | Hobbit House Romania — Poiana Cozia',
            ],
            'description' => [
                'ro' => 'Căsuța de Hobbit (casa hobbit / hobbit house) în Poiana, Parcul Național Cozia — ușă rotundă, piatră, terasă cu cuptor, până la 6 persoane. Cea mai specială cazare tip hobbit din Vâlcea.',
                'en' => 'Căsuța de Hobbit — a real hobbit house in Poiana, Cozia National Park, Romania: round door, stone facade, terrace oven, up to 6 guests. Unique hobbit-style stay in Vâlcea.',
            ],
            'image' => '/media/casuta-de-hobbit/exterior-day.jpg',
            'keywords' => 'casa hobbit, căsuța de hobbit, hobbit house România, hobbit house Cozia, cazare hobbit Poiana, cazare tip hobbit Vâlcea',
        ],
        'facility/atv' => [
            'path' => '/facility/atv',
            'name' => 'Tururi ATV',
            'title' => [
                'ro' => 'Tururi ATV Poiana Cozia | Poiana Coziei Retreat',
                'en' => 'ATV Tours Poiana Cozia | Poiana Coziei Retreat',
            ],
            'description' => [
                'ro' => 'Tururi ATV pe crestele din jurul Poienii, Parcul Național Cozia. Experiențe outdoor la Poiana Coziei Retreat.',
                'en' => 'ATV tours on the ridges around Poiana, Cozia National Park. Outdoor experiences at Poiana Coziei Retreat.',
            ],
            'image' => '/media/atv/atv-ridge-fleet.jpg',
        ],
        'facility/zona-relaxare' => [
            'path' => '/facility/zona-relaxare',
            'name' => 'Zona de relaxare',
            'title' => [
                'ro' => 'Zona de relaxare & jacuzzi | Poiana Coziei Retreat',
                'en' => 'Relax zone & jacuzzi | Poiana Coziei Retreat',
            ],
            'description' => [
                'ro' => 'Jacuzzi și zonă de relaxare în natură, la Poiana Coziei Retreat, Parcul Național Cozia.',
                'en' => 'Jacuzzi and outdoor relax zone at Poiana Coziei Retreat, Cozia National Park.',
            ],
            'image' => '/media/zona-relaxare/jacuzzi-sunset-jets.jpg',
        ],
        'facility/gastronomie' => [
            'path' => '/facility/gastronomie',
            'name' => 'Gastronomie',
            'title' => [
                'ro' => 'Gastronomie locală | Poiana Coziei Retreat',
                'en' => 'Local gastronomy | Poiana Coziei Retreat',
            ],
            'description' => [
                'ro' => 'Masă și gastronomie locală la Poiana Coziei Retreat — arome de munte în Poiana, județul Vâlcea.',
                'en' => 'Local dining at Poiana Coziei Retreat — mountain flavours in Poiana, Vâlcea.',
            ],
            'image' => '/media/gastronomie/platou-taranesc.jpg',
        ],
    ];
}

function pcr_seo_base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim(dirname($script), '/');
    if ($dir === '' || $dir === '/' || $dir === '.') {
        return '';
    }
    return $dir;
}

function pcr_seo_request_key(): string
{
    $uri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $base = pcr_seo_base_path();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base)) ?: '/';
    }
    $uri = '/' . trim($uri, '/');
    if ($uri === '/') {
        return 'home';
    }
    $key = trim($uri, '/');
    $pages = pcr_seo_pages();
    return isset($pages[$key]) ? $key : 'home';
}

/**
 * @return array{title:string,description:string,canonical:string,image:string,keywords:?string,name:?string,path:string,key:string}
 */
function pcr_seo_resolve(string $lang = 'ro'): array
{
    $lang = $lang === 'en' ? 'en' : 'ro';
    $key = pcr_seo_request_key();
    $pages = pcr_seo_pages();
    $page = $pages[$key] ?? $pages['home'];
    $base = pcr_seo_base_path();
    $path = (string) ($page['path'] ?? '/');
    $canonicalPath = $base . ($path === '/' ? '/' : $path);
    $imagePath = $base . (string) $page['image'];

    return [
        'key' => $key,
        'path' => $path,
        'name' => isset($page['name']) ? (string) $page['name'] : null,
        'title' => (string) ($page['title'][$lang] ?? $page['title']['ro']),
        'description' => (string) ($page['description'][$lang] ?? $page['description']['ro']),
        'canonical' => PCR_SEO_ORIGIN . $canonicalPath,
        'image' => PCR_SEO_ORIGIN . $imagePath,
        'keywords' => isset($page['keywords']) ? (string) $page['keywords'] : null,
    ];
}

function pcr_seo_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Inject title/meta/OG/JSON-LD into the Vite app.html shell.
 */
function pcr_seo_inject(string $html, string $lang = 'ro'): string
{
    $seo = pcr_seo_resolve($lang);
    $title = pcr_seo_h($seo['title']);
    $desc = pcr_seo_h($seo['description']);
    $canon = pcr_seo_h($seo['canonical']);
    $image = pcr_seo_h($seo['image']);
    $robots = 'index, follow, max-image-preview:large';
    if (str_contains(pcr_seo_base_path(), '/test')) {
        $robots = 'noindex, nofollow';
    }

    $html = preg_replace('/<title>.*?<\/title>/is', '<title>' . $title . '</title>', $html, 1) ?? $html;
    $html = preg_replace(
        '/<meta\s+name="description"\s+content="[^"]*"\s*\/?>/i',
        '<meta name="description" content="' . $desc . '" />',
        $html,
        1
    ) ?? $html;

    $extra = "\n    <meta name=\"robots\" content=\"" . pcr_seo_h($robots) . "\" />"
        . "\n    <link rel=\"canonical\" href=\"{$canon}\" />"
        . "\n    <meta property=\"og:type\" content=\"" . ($seo['key'] === 'home' ? 'website' : 'article') . "\" />"
        . "\n    <meta property=\"og:site_name\" content=\"" . pcr_seo_h(PCR_SEO_SITE) . "\" />"
        . "\n    <meta property=\"og:locale\" content=\"" . ($lang === 'en' ? 'en_US' : 'ro_RO') . "\" />"
        . "\n    <meta property=\"og:title\" content=\"{$title}\" />"
        . "\n    <meta property=\"og:description\" content=\"{$desc}\" />"
        . "\n    <meta property=\"og:url\" content=\"{$canon}\" />"
        . "\n    <meta property=\"og:image\" content=\"{$image}\" />"
        . "\n    <meta name=\"twitter:card\" content=\"summary_large_image\" />"
        . "\n    <meta name=\"twitter:title\" content=\"{$title}\" />"
        . "\n    <meta name=\"twitter:description\" content=\"{$desc}\" />"
        . "\n    <meta name=\"twitter:image\" content=\"{$image}\" />";

    if (!empty($seo['keywords'])) {
        $extra .= "\n    <meta name=\"keywords\" content=\"" . pcr_seo_h($seo['keywords']) . "\" />";
    }

    $business = [
        '@context' => 'https://schema.org',
        '@type' => ['LodgingBusiness', 'Resort'],
        'name' => PCR_SEO_SITE,
        'url' => PCR_SEO_ORIGIN . (pcr_seo_base_path() ?: '') . '/',
        'image' => PCR_SEO_ORIGIN . pcr_seo_base_path() . '/media/casa-din-piatra/exterior-day.jpg',
        'description' => $seo['key'] === 'home' ? $seo['description'] : pcr_seo_pages()['home']['description'][$lang],
        'telephone' => ['+40737017806', '+40764783425', '+40737017805'],
        'email' => 'contact@poianacozieiretreat.ro',
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Poiana',
            'addressRegion' => 'Vâlcea',
            'addressCountry' => 'RO',
        ],
        'priceRange' => '$$',
    ];
    $extra .= "\n    <script type=\"application/ld+json\">" . json_encode($business, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';

    if (str_starts_with($seo['key'], 'stay/') && $seo['name']) {
        $vr = [
            '@context' => 'https://schema.org',
            '@type' => 'VacationRental',
            'name' => $seo['name'],
            'description' => $seo['description'],
            'image' => $seo['image'],
            'url' => $seo['canonical'],
            'address' => $business['address'],
        ];
        $extra .= "\n    <script type=\"application/ld+json\">" . json_encode($vr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    }

    // Noscript crawlable blurb for key landing pages
    if ($seo['key'] === 'stay/casuta-de-hobbit') {
        $extra .= "\n    <!-- SEO: Căsuța de Hobbit / casa hobbit / hobbit house România, Poiana Cozia -->";
    }

    return preg_replace('/<head([^>]*)>/i', '<head$1>' . $extra, $html, 1) ?? ($extra . $html);
}

function pcr_seo_render_app(string $appFile, string $lang = 'ro'): void
{
    $html = file_get_contents($appFile);
    if ($html === false) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "App missing.\n";
        exit;
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo pcr_seo_inject($html, $lang);
}
