/** Curated gallery for Casa din Piatră — files live in public/media/casa-din-piatra/ */

const base = `${import.meta.env.BASE_URL}media/casa-din-piatra`.replace(/\/{2,}/g, '/')

function src(name) {
  return `${base}/${name}.jpg`
}

export const CASA_DIN_PIATRA_SLUG = 'casa-din-piatra'

export const casaDinPiatraGallery = {
  slug: CASA_DIN_PIATRA_SLUG,
  hero: src('exterior-day'),
  cover: src('exterior-day'),
  categories: [
    {
      id: 'exterior',
      photos: [
        { src: src('exterior-day'), altKey: 'photoExteriorDay' },
        { src: src('exterior-front'), altKey: 'photoExteriorFront' },
        { src: src('exterior-entrance'), altKey: 'photoExteriorEntrance' },
        { src: src('exterior-sign'), altKey: 'photoExteriorSign' },
        { src: src('exterior-terrace-side'), altKey: 'photoExteriorSide' },
        { src: src('exterior-winter'), altKey: 'photoExteriorWinter' },
        { src: src('exterior-winter-yard'), altKey: 'photoExteriorWinterYard' },
        { src: src('exterior-night'), altKey: 'photoExteriorNight' },
      ],
    },
    {
      id: 'terrace',
      photos: [
        { src: src('terrace-oven'), altKey: 'photoTerraceOven' },
        { src: src('terrace-dining'), altKey: 'photoTerraceDining' },
        { src: src('terrace-fire'), altKey: 'photoTerraceFire' },
        { src: src('terrace-daisies'), altKey: 'photoTerraceDaisies' },
        { src: src('terrace-garden'), altKey: 'photoTerraceGarden' },
        { src: src('terrace-orchard'), altKey: 'photoTerraceOrchard' },
      ],
    },
    {
      id: 'interior',
      photos: [
        { src: src('living-fireplace'), altKey: 'photoLivingFireplace' },
        { src: src('living-hall'), altKey: 'photoLivingHall' },
        { src: src('living-lounge'), altKey: 'photoLivingLounge' },
        { src: src('living-details'), altKey: 'photoLivingDetails' },
        { src: src('living-window'), altKey: 'photoLivingWindow' },
        { src: src('living-table'), altKey: 'photoLivingTable' },
      ],
    },
    {
      id: 'kitchen',
      photos: [{ src: src('kitchen'), altKey: 'photoKitchen' }],
    },
    {
      id: 'bedroom',
      photos: [{ src: src('bedroom'), altKey: 'photoBedroom' }],
    },
    {
      id: 'views',
      photos: [
        { src: src('view-balcony'), altKey: 'photoViewBalcony' },
        { src: src('view-flowers'), altKey: 'photoViewFlowers' },
        { src: src('view-sunset'), altKey: 'photoViewSunset' },
        { src: src('view-meadow'), altKey: 'photoViewMeadow' },
        { src: src('view-dusk'), altKey: 'photoViewDusk' },
        { src: src('view-mist'), altKey: 'photoViewMist' },
        { src: src('view-sheep'), altKey: 'photoViewSheep' },
      ],
    },
  ],
}

export function galleryForSlug(slug) {
  if (slug === CASA_DIN_PIATRA_SLUG) return casaDinPiatraGallery
  return null
}
