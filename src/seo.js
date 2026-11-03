/** Client-side SEO helpers — keep in sync with public/includes/seo.php */

export const SITE_ORIGIN = 'https://poianacozieiretreat.ro'
export const SITE_NAME = 'Poiana Coziei Retreat'
export const SITE_LOCATION = 'Poiana, județul Vâlcea — Parcul Național Cozia, România'

const pages = {
  home: {
    title: {
      ro: 'Poiana Coziei Retreat | Cazare Cozia — Casa Hobbit, Casa din Piatră',
      en: 'Poiana Coziei Retreat | Cozia Stay — Hobbit House & Stone House',
    },
    description: {
      ro: 'Cazare în Poiana, Parcul Național Cozia: Căsuța de Hobbit (casa hobbit / hobbit house), Casa din Piatră și Căsuța din Poiană. Rezervă un refugiu la munte în Vâlcea.',
      en: 'Stay in Poiana, Cozia National Park: Căsuța de Hobbit (hobbit house), Casa din Piatră and Căsuța din Poiană. Book a mountain retreat in Vâlcea, Romania.',
    },
    image: '/media/casa-din-piatra/exterior-day.jpg',
    path: '/',
  },
  'stay/casa-din-piatra': {
    title: {
      ro: 'Casa din Piatră | Cazare Poiana Cozia — Poiana Coziei Retreat',
      en: 'Casa din Piatră | Poiana Cozia Stay — Poiana Coziei Retreat',
    },
    description: {
      ro: 'Casa din Piatră în Poiana, Parcul Național Cozia — cazare spațioasă cu șemineu, terasă și priveliște de munte. Rezervă la Poiana Coziei Retreat.',
      en: 'Casa din Piatră in Poiana, Cozia National Park — spacious mountain stay with fireplace, terrace and views. Book at Poiana Coziei Retreat.',
    },
    image: '/media/casa-din-piatra/exterior-day.jpg',
    name: 'Casa din Piatră',
    path: '/stay/casa-din-piatra',
  },
  'stay/casuta-din-poiana': {
    title: {
      ro: 'Căsuța din Poiană | Cazare Cozia — Poiana Coziei Retreat',
      en: 'Căsuța din Poiană | Cozia Cottage — Poiana Coziei Retreat',
    },
    description: {
      ro: 'Căsuța din Poiană — cazare intimă în Poiana, județul Vâlcea, în Parcul Național Cozia. Ideală pentru cupluri și familii mici.',
      en: 'Căsuța din Poiană — intimate cottage in Poiana, Vâlcea, Cozia National Park. Ideal for couples and small families.',
    },
    image: '/media/casuta-din-poiana/exterior-day.jpg',
    name: 'Căsuța din Poiană',
    path: '/stay/casuta-din-poiana',
  },
  'stay/casuta-de-hobbit': {
    title: {
      ro: 'Căsuța de Hobbit | Casa Hobbit Poiana Cozia — Hobbit House România',
      en: 'Căsuța de Hobbit | Hobbit House Romania — Poiana Cozia',
    },
    description: {
      ro: 'Căsuța de Hobbit (casa hobbit / hobbit house) în Poiana, Parcul Național Cozia — ușă rotundă, piatră, terasă cu cuptor, până la 6 persoane. Cea mai specială cazare tip hobbit din Vâlcea.',
      en: 'Căsuța de Hobbit — a real hobbit house in Poiana, Cozia National Park, Romania: round door, stone facade, terrace oven, up to 6 guests. Unique hobbit-style stay in Vâlcea.',
    },
    image: '/media/casuta-de-hobbit/exterior-day.jpg',
    name: 'Căsuța de Hobbit',
    path: '/stay/casuta-de-hobbit',
    keywords: [
      'casa hobbit',
      'căsuța de hobbit',
      'hobbit house România',
      'hobbit house Cozia',
      'cazare hobbit Poiana',
      'cazare tip hobbit Vâlcea',
    ],
  },
  'facility/atv': {
    title: {
      ro: 'Tururi ATV Poiana Cozia | Poiana Coziei Retreat',
      en: 'ATV Tours Poiana Cozia | Poiana Coziei Retreat',
    },
    description: {
      ro: 'Tururi ATV pe crestele din jurul Poienii, Parcul Național Cozia. Experiențe outdoor la Poiana Coziei Retreat.',
      en: 'ATV tours on the ridges around Poiana, Cozia National Park. Outdoor experiences at Poiana Coziei Retreat.',
    },
    image: '/media/atv/atv-ridge-fleet.jpg',
    name: 'Tururi ATV',
    path: '/facility/atv',
  },
  'facility/zona-relaxare': {
    title: {
      ro: 'Zona de relaxare & jacuzzi | Poiana Coziei Retreat',
      en: 'Relax zone & jacuzzi | Poiana Coziei Retreat',
    },
    description: {
      ro: 'Jacuzzi și zonă de relaxare în natură, la Poiana Coziei Retreat, Parcul Național Cozia.',
      en: 'Jacuzzi and outdoor relax zone at Poiana Coziei Retreat, Cozia National Park.',
    },
    image: '/media/zona-relaxare/jacuzzi-sunset-jets.jpg',
    name: 'Zona de relaxare',
    path: '/facility/zona-relaxare',
  },
  'facility/gastronomie': {
    title: {
      ro: 'Gastronomie locală | Poiana Coziei Retreat',
      en: 'Local gastronomy | Poiana Coziei Retreat',
    },
    description: {
      ro: 'Masă și gastronomie locală la Poiana Coziei Retreat — arome de munte în Poiana, județul Vâlcea.',
      en: 'Local dining at Poiana Coziei Retreat — mountain flavours in Poiana, Vâlcea.',
    },
    image: '/media/gastronomie/platou-taranesc.jpg',
    name: 'Gastronomie',
    path: '/facility/gastronomie',
  },
}

export function appBasePath() {
  const base = import.meta.env.BASE_URL || '/'
  return base.endsWith('/') ? base.slice(0, -1) : base
}

export function absoluteUrl(path = '/') {
  const base = appBasePath()
  const clean = path.startsWith('/') ? path : `/${path}`
  if (!base || base === '/') {
    return `${SITE_ORIGIN}${clean === '/' ? '/' : clean}`
  }
  return `${SITE_ORIGIN}${base}${clean === '/' ? '/' : clean}`
}

export function mediaAbsoluteUrl(path) {
  const base = appBasePath()
  const clean = path.startsWith('/') ? path : `/${path}`
  if (!base || base === '/') {
    return `${SITE_ORIGIN}${clean}`
  }
  return `${SITE_ORIGIN}${base}${clean}`
}

export function routePathFromState(route) {
  if (route?.view === 'cabin' && route.slug) return `/stay/${route.slug}`
  if (route?.view === 'facility' && route.slug) return `/facility/${route.slug}`
  return '/'
}

export function seoPageKey(route) {
  const path = routePathFromState(route).replace(/^\//, '')
  return path === '' ? 'home' : path
}

export function getSeoPage(route, lang = 'ro') {
  const key = seoPageKey(route)
  const page = pages[key] || pages.home
  const loc = lang === 'en' ? 'en' : 'ro'
  return {
    key,
    title: page.title[loc] || page.title.ro,
    description: page.description[loc] || page.description.ro,
    image: mediaAbsoluteUrl(page.image),
    canonical: absoluteUrl(page.path || '/'),
    path: page.path || '/',
    name: page.name || SITE_NAME,
    keywords: page.keywords || [],
  }
}

function upsertMeta(attr, key, content) {
  if (!content) return
  let el = document.head.querySelector(`meta[${attr}="${key}"]`)
  if (!el) {
    el = document.createElement('meta')
    el.setAttribute(attr, key)
    document.head.appendChild(el)
  }
  el.setAttribute('content', content)
}

function upsertLink(rel, href) {
  if (!href) return
  let el = document.head.querySelector(`link[rel="${rel}"]`)
  if (!el) {
    el = document.createElement('link')
    el.setAttribute('rel', rel)
    document.head.appendChild(el)
  }
  el.setAttribute('href', href)
}

function upsertJsonLd(id, data) {
  let el = document.getElementById(id)
  if (!el) {
    el = document.createElement('script')
    el.type = 'application/ld+json'
    el.id = id
    document.head.appendChild(el)
  }
  el.textContent = JSON.stringify(data)
}

export function applySeo(route, lang = 'ro') {
  const seo = getSeoPage(route, lang)
  document.title = seo.title
  upsertMeta('name', 'description', seo.description)
  if (seo.keywords.length) {
    upsertMeta('name', 'keywords', seo.keywords.join(', '))
  }
  upsertMeta('name', 'robots', 'index, follow, max-image-preview:large')
  upsertMeta('property', 'og:type', seo.key === 'home' ? 'website' : 'article')
  upsertMeta('property', 'og:site_name', SITE_NAME)
  upsertMeta('property', 'og:locale', lang === 'en' ? 'en_US' : 'ro_RO')
  upsertMeta('property', 'og:title', seo.title)
  upsertMeta('property', 'og:description', seo.description)
  upsertMeta('property', 'og:url', seo.canonical)
  upsertMeta('property', 'og:image', seo.image)
  upsertMeta('name', 'twitter:card', 'summary_large_image')
  upsertMeta('name', 'twitter:title', seo.title)
  upsertMeta('name', 'twitter:description', seo.description)
  upsertMeta('name', 'twitter:image', seo.image)
  upsertLink('canonical', seo.canonical)

  const business = {
    '@context': 'https://schema.org',
    '@type': ['LodgingBusiness', 'Resort'],
    name: SITE_NAME,
    url: absoluteUrl('/'),
    image: mediaAbsoluteUrl('/media/casa-din-piatra/exterior-day.jpg'),
    description: pages.home.description[lang === 'en' ? 'en' : 'ro'],
    telephone: ['+40737017806', '+40764783425', '+40737017805'],
    email: 'contact@poianacozieiretreat.ro',
    address: {
      '@type': 'PostalAddress',
      addressLocality: 'Poiana',
      addressRegion: 'Vâlcea',
      addressCountry: 'RO',
    },
    geo: {
      '@type': 'GeoCoordinates',
      latitude: 45.337031,
      longitude: 24.45951,
    },
    aggregateRating: {
      '@type': 'AggregateRating',
      ratingValue: 5,
      reviewCount: 383,
      bestRating: 5,
      worstRating: 1,
    },
    priceRange: '$$',
    knowsLanguage: ['ro', 'en'],
  }

  upsertJsonLd('pcr-ld-business', business)

  if (seo.key.startsWith('stay/')) {
    upsertJsonLd('pcr-ld-page', {
      '@context': 'https://schema.org',
      '@type': 'VacationRental',
      name: seo.name,
      description: seo.description,
      image: seo.image,
      url: seo.canonical,
      address: business.address,
      containedInPlace: {
        '@type': 'LodgingBusiness',
        name: SITE_NAME,
        url: absoluteUrl('/'),
      },
    })
    upsertJsonLd('pcr-ld-breadcrumb', {
      '@context': 'https://schema.org',
      '@type': 'BreadcrumbList',
      itemListElement: [
        { '@type': 'ListItem', position: 1, name: SITE_NAME, item: absoluteUrl('/') },
        { '@type': 'ListItem', position: 2, name: seo.name, item: seo.canonical },
      ],
    })
  } else if (seo.key.startsWith('facility/')) {
    upsertJsonLd('pcr-ld-page', {
      '@context': 'https://schema.org',
      '@type': 'TouristAttraction',
      name: seo.name,
      description: seo.description,
      image: seo.image,
      url: seo.canonical,
      address: business.address,
    })
  } else {
    const pageLd = document.getElementById('pcr-ld-page')
    if (pageLd) pageLd.remove()
    const crumbs = document.getElementById('pcr-ld-breadcrumb')
    if (crumbs) crumbs.remove()
  }

  return seo
}

export function pathHref(path) {
  const base = appBasePath()
  const clean = path.startsWith('/') ? path : `/${path}`
  if (!base) return clean
  return `${base}${clean}`
}
