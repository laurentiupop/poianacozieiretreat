/** Shared facility / experience galleries — images under public/media/<slug>/ */

function mediaBase(slug) {
  return `${import.meta.env.BASE_URL}media/${slug}`.replace(/\/{2,}/g, '/')
}

function photo(slug, name, altKey) {
  return { src: `${mediaBase(slug)}/${name}.jpg`, altKey }
}

export const ZONA_RELAXARE_SLUG = 'zona-relaxare'
export const ATV_SLUG = 'atv'
export const GASTRONOMIE_SLUG = 'gastronomie'

const zonaRelaxare = {
  slug: ZONA_RELAXARE_SLUG,
  sectionId: 'relax',
  hero: `${mediaBase(ZONA_RELAXARE_SLUG)}/jacuzzi-sunset-jets.jpg`,
  cover: `${mediaBase(ZONA_RELAXARE_SLUG)}/jacuzzi-sunset-jets.jpg`,
  copy: {
    title: 'facilityRelaxTitle',
    lead: 'facilityRelaxLead',
    body: 'facilityRelaxBody',
    features: 'facilityRelaxFeatures',
    aboutEyebrow: 'facilityRelaxAboutEyebrow',
    aboutTitle: 'facilityRelaxAboutTitle',
    galleryLead: 'facilityRelaxGalleryLead',
    ctaTitle: 'facilityRelaxCtaTitle',
    ctaLead: 'facilityRelaxCtaLead',
    teaserBody: 'facilityRelaxTeaserBody',
    viewCta: 'facilityViewPhotos',
    sharedNote: 'facilitySharedNote',
  },
  categories: [
    {
      id: 'jacuzzi',
      photos: [
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-sunset-jets', 'relaxPhotoJacuzziSunset'),
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-night-leds', 'relaxPhotoJacuzziNight'),
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-day-wide', 'relaxPhotoJacuzziWide'),
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-day-rails', 'relaxPhotoJacuzziRails'),
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-overhead', 'relaxPhotoJacuzziOverhead'),
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-forest', 'relaxPhotoJacuzzi'),
        photo(ZONA_RELAXARE_SLUG, 'jacuzzi-night-exterior', 'relaxPhotoJacuzziExterior'),
      ],
    },
    {
      id: 'salt',
      photos: [photo(ZONA_RELAXARE_SLUG, 'salt-wall', 'relaxPhotoSalt')],
    },
    {
      id: 'lounge',
      photos: [
        photo(ZONA_RELAXARE_SLUG, 'lounge-hammocks', 'relaxPhotoHammocks'),
        photo(ZONA_RELAXARE_SLUG, 'lounge-swing', 'relaxPhotoSwing'),
        photo(ZONA_RELAXARE_SLUG, 'lounge-autumn', 'relaxPhotoAutumn'),
        photo(ZONA_RELAXARE_SLUG, 'lounge-evening', 'relaxPhotoEvening'),
        photo(ZONA_RELAXARE_SLUG, 'lounge-sunset', 'relaxPhotoSunset'),
      ],
    },
  ],
}

const atv = {
  slug: ATV_SLUG,
  sectionId: 'atv',
  hero: `${mediaBase(ATV_SLUG)}/atv-ridge-fleet.jpg`,
  cover: `${mediaBase(ATV_SLUG)}/atv-ridge-fleet.jpg`,
  copy: {
    title: 'facilityAtvTitle',
    lead: 'facilityAtvLead',
    body: 'facilityAtvBody',
    features: 'facilityAtvFeatures',
    aboutEyebrow: 'facilityAtvAboutEyebrow',
    aboutTitle: 'facilityAtvAboutTitle',
    galleryLead: 'facilityAtvGalleryLead',
    ctaTitle: 'facilityAtvCtaTitle',
    ctaLead: 'facilityAtvCtaLead',
    teaserBody: 'facilityAtvTeaserBody',
    viewCta: 'facilityAtvViewPhotos',
    sharedNote: 'facilityAtvSharedNote',
  },
  categories: [
    {
      id: 'tours',
      photos: [
        photo(ATV_SLUG, 'atv-ridge-fleet', 'atvPhotoRidgeFleet'),
        photo(ATV_SLUG, 'atv-group-tour', 'atvPhotoGroupTour'),
        photo(ATV_SLUG, 'atv-guests-viewpoint', 'atvPhotoGuests'),
        photo(ATV_SLUG, 'atv-meadow-front', 'atvPhotoMeadow'),
      ],
    },
    {
      id: 'trails',
      photos: [
        photo(ATV_SLUG, 'atv-sunset-pov', 'atvPhotoSunset'),
        photo(ATV_SLUG, 'atv-ridge-headlights', 'atvPhotoHeadlights'),
        photo(ATV_SLUG, 'atv-winter-trail', 'atvPhotoWinter'),
      ],
    },
  ],
}

const gastronomie = {
  slug: GASTRONOMIE_SLUG,
  sectionId: 'food',
  hero: `${mediaBase(GASTRONOMIE_SLUG)}/aperitiv-masa-mosaic.jpg`,
  cover: `${mediaBase(GASTRONOMIE_SLUG)}/aperitiv-masa-mosaic.jpg`,
  copy: {
    title: 'facilityFoodTitle',
    lead: 'facilityFoodLead',
    body: 'facilityFoodBody',
    features: 'facilityFoodFeatures',
    aboutEyebrow: 'facilityFoodAboutEyebrow',
    aboutTitle: 'facilityFoodAboutTitle',
    galleryLead: 'facilityFoodGalleryLead',
    ctaTitle: 'facilityFoodCtaTitle',
    ctaLead: 'facilityFoodCtaLead',
    teaserBody: 'facilityFoodTeaserBody',
    viewCta: 'facilityFoodViewPhotos',
    sharedNote: 'facilityFoodSharedNote',
  },
  categories: [
    {
      id: 'dishes',
      photos: [
        photo(GASTRONOMIE_SLUG, 'ciorba-fasole', 'foodPhotoCiorba'),
        photo(GASTRONOMIE_SLUG, 'papanasi-afine', 'foodPhotoPapanasi'),
        photo(GASTRONOMIE_SLUG, 'cozonac-almonds', 'foodPhotoCozonac'),
        photo(GASTRONOMIE_SLUG, 'cornulete-zahar', 'foodPhotoCornulete'),
        photo(GASTRONOMIE_SLUG, 'scovergi-basket', 'foodPhotoScovergi'),
        photo(GASTRONOMIE_SLUG, 'placinta-mere', 'foodPhotoPlacinta'),
        photo(GASTRONOMIE_SLUG, 'mic-dejun-carnati', 'foodPhotoCarnati'),
      ],
    },
    {
      id: 'table',
      photos: [
        photo(GASTRONOMIE_SLUG, 'aperitiv-masa-mosaic', 'foodPhotoAperitivMosaic'),
        photo(GASTRONOMIE_SLUG, 'platou-taranesc', 'foodPhotoPlatouTaranesc'),
        photo(GASTRONOMIE_SLUG, 'aperitiv-textile', 'foodPhotoAperitivTextile'),
        photo(GASTRONOMIE_SLUG, 'aperitiv-platou-lemn', 'foodPhotoAperitivLemn'),
        photo(GASTRONOMIE_SLUG, 'platou-aperitiv-afumat', 'foodPhotoAperitivAfumat'),
        photo(GASTRONOMIE_SLUG, 'grill-platou-mix', 'foodPhotoGrill'),
        photo(GASTRONOMIE_SLUG, 'platou-mic-dejun', 'foodPhotoPlatouMicDejun'),
        photo(GASTRONOMIE_SLUG, 'paine-munte', 'foodPhotoPaine'),
        photo(GASTRONOMIE_SLUG, 'cozonac-terasa', 'foodPhotoCozonacTerasa'),
      ],
    },
  ],
}

const FACILITIES = {
  [ZONA_RELAXARE_SLUG]: zonaRelaxare,
  [ATV_SLUG]: atv,
  [GASTRONOMIE_SLUG]: gastronomie,
}

export function facilityForSlug(slug) {
  return FACILITIES[slug] || null
}

export function allFacilities() {
  return Object.values(FACILITIES)
}
