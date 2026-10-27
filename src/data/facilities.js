/** Shared facility galleries — images under public/media/<slug>/ */

function mediaBase(slug) {
  return `${import.meta.env.BASE_URL}media/${slug}`.replace(/\/{2,}/g, '/')
}

function photo(slug, name, altKey) {
  return { src: `${mediaBase(slug)}/${name}.jpg`, altKey }
}

export const ZONA_RELAXARE_SLUG = 'zona-relaxare'

const zonaRelaxare = {
  slug: ZONA_RELAXARE_SLUG,
  hero: `${mediaBase(ZONA_RELAXARE_SLUG)}/jacuzzi-forest.jpg`,
  cover: `${mediaBase(ZONA_RELAXARE_SLUG)}/jacuzzi-forest.jpg`,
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
  },
  categories: [
    {
      id: 'jacuzzi',
      photos: [photo(ZONA_RELAXARE_SLUG, 'jacuzzi-forest', 'relaxPhotoJacuzzi')],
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

const FACILITIES = {
  [ZONA_RELAXARE_SLUG]: zonaRelaxare,
}

export function facilityForSlug(slug) {
  return FACILITIES[slug] || null
}

export function allFacilities() {
  return Object.values(FACILITIES)
}
