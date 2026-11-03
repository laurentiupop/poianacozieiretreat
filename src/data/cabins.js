/** Cabin gallery manifests — images live under public/media/<slug>/ */

function mediaBase(slug) {
  return `${import.meta.env.BASE_URL}media/${slug}`.replace(/\/{2,}/g, '/')
}

function photo(slug, name, altKey) {
  return { src: `${mediaBase(slug)}/${name}.jpg`, altKey }
}

export const CASA_DIN_PIATRA_SLUG = 'casa-din-piatra'
export const CASUTA_DIN_POIANA_SLUG = 'casuta-din-poiana'
export const CASUTA_DE_HOBBIT_SLUG = 'casuta-de-hobbit'

const casaDinPiatra = {
  slug: CASA_DIN_PIATRA_SLUG,
  hero: `${mediaBase(CASA_DIN_PIATRA_SLUG)}/exterior-day.jpg`,
  cover: `${mediaBase(CASA_DIN_PIATRA_SLUG)}/exterior-day.jpg`,
  copy: {
    title: 'stay1Title',
    lead: 'stay1Lead',
    body: 'stay1Body',
    features: 'stay1Features',
    aboutEyebrow: 'cabin1AboutEyebrow',
    aboutTitle: 'cabin1AboutTitle',
    galleryLead: 'cabin1GalleryLead',
    ctaTitle: 'cabin1CtaTitle',
    ctaLead: 'cabin1CtaLead',
  },
  categories: [
    {
      id: 'exterior',
      photos: [
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-day', 'photoExteriorDay'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-front', 'photoExteriorFront'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-entrance', 'photoExteriorEntrance'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-sign', 'photoExteriorSign'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-terrace-side', 'photoExteriorSide'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-winter', 'photoExteriorWinter'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-winter-yard', 'photoExteriorWinterYard'),
        photo(CASA_DIN_PIATRA_SLUG, 'exterior-night', 'photoExteriorNight'),
      ],
    },
    {
      id: 'terrace',
      photos: [
        photo(CASA_DIN_PIATRA_SLUG, 'terrace-oven', 'photoTerraceOven'),
        photo(CASA_DIN_PIATRA_SLUG, 'terrace-dining', 'photoTerraceDining'),
        photo(CASA_DIN_PIATRA_SLUG, 'terrace-fire', 'photoTerraceFire'),
        photo(CASA_DIN_PIATRA_SLUG, 'terrace-daisies', 'photoTerraceDaisies'),
        photo(CASA_DIN_PIATRA_SLUG, 'terrace-garden', 'photoTerraceGarden'),
        photo(CASA_DIN_PIATRA_SLUG, 'terrace-orchard', 'photoTerraceOrchard'),
      ],
    },
    {
      id: 'interior',
      photos: [
        photo(CASA_DIN_PIATRA_SLUG, 'living-wide', 'photoLivingWide'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-overview', 'photoLivingOverview'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-fireplace', 'photoLivingFireplace'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-hall', 'photoLivingHall'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-lounge', 'photoLivingLounge'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-details', 'photoLivingDetails'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-window', 'photoLivingWindow'),
        photo(CASA_DIN_PIATRA_SLUG, 'living-table', 'photoLivingTable'),
      ],
    },
    {
      id: 'kitchen',
      photos: [photo(CASA_DIN_PIATRA_SLUG, 'kitchen', 'photoKitchen')],
    },
    {
      id: 'bedroom',
      photos: [
        photo(CASA_DIN_PIATRA_SLUG, 'bedroom', 'photoBedroom'),
        photo(CASA_DIN_PIATRA_SLUG, 'bedroom-folk', 'photoBedroomFolk'),
      ],
    },
    {
      id: 'views',
      photos: [
        photo(CASA_DIN_PIATRA_SLUG, 'view-balcony', 'photoViewBalcony'),
        photo(CASA_DIN_PIATRA_SLUG, 'view-flowers', 'photoViewFlowers'),
        photo(CASA_DIN_PIATRA_SLUG, 'view-sunset', 'photoViewSunset'),
        photo(CASA_DIN_PIATRA_SLUG, 'view-meadow', 'photoViewMeadow'),
        photo(CASA_DIN_PIATRA_SLUG, 'view-dusk', 'photoViewDusk'),
        photo(CASA_DIN_PIATRA_SLUG, 'view-mist', 'photoViewMist'),
        photo(CASA_DIN_PIATRA_SLUG, 'view-sheep', 'photoViewSheep'),
      ],
    },
  ],
}

const casutaDinPoiana = {
  slug: CASUTA_DIN_POIANA_SLUG,
  hero: `${mediaBase(CASUTA_DIN_POIANA_SLUG)}/exterior-day.jpg`,
  cover: `${mediaBase(CASUTA_DIN_POIANA_SLUG)}/exterior-day.jpg`,
  copy: {
    title: 'stay2Title',
    lead: 'stay2Lead',
    body: 'stay2Body',
    features: 'stay2Features',
    aboutEyebrow: 'cabin2AboutEyebrow',
    aboutTitle: 'cabin2AboutTitle',
    galleryLead: 'cabin2GalleryLead',
    ctaTitle: 'cabin2CtaTitle',
    ctaLead: 'cabin2CtaLead',
  },
  categories: [
    {
      id: 'exterior',
      photos: [
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-day', 'poianaPhotoExteriorDay'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-spring', 'poianaPhotoExteriorSpring'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-roses', 'poianaPhotoExteriorRoses'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-dusk', 'poianaPhotoExteriorDusk'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-blossom', 'poianaPhotoExteriorBlossom'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-winter', 'poianaPhotoExteriorWinter'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-sign', 'poianaPhotoExteriorSign'),
        photo(CASUTA_DIN_POIANA_SLUG, 'exterior-path', 'poianaPhotoExteriorPath'),
      ],
    },
    {
      id: 'terrace',
      photos: [
        photo(CASUTA_DIN_POIANA_SLUG, 'terrace-dining', 'poianaPhotoTerraceDining'),
        photo(CASUTA_DIN_POIANA_SLUG, 'terrace-balcony', 'poianaPhotoTerraceBalcony'),
        photo(CASUTA_DIN_POIANA_SLUG, 'terrace-flowers', 'poianaPhotoTerraceFlowers'),
        photo(CASUTA_DIN_POIANA_SLUG, 'terrace-firepit', 'poianaPhotoTerraceFirepit'),
        photo(CASUTA_DIN_POIANA_SLUG, 'terrace-yard', 'poianaPhotoTerraceYard'),
      ],
    },
    {
      id: 'interior',
      photos: [
        photo(CASUTA_DIN_POIANA_SLUG, 'living-sofa', 'poianaPhotoLivingSofa'),
        photo(CASUTA_DIN_POIANA_SLUG, 'living-tub', 'poianaPhotoLivingTub'),
        photo(CASUTA_DIN_POIANA_SLUG, 'living-stove', 'poianaPhotoLivingStove'),
        photo(CASUTA_DIN_POIANA_SLUG, 'living-chest', 'poianaPhotoLivingChest'),
        photo(CASUTA_DIN_POIANA_SLUG, 'living-stairs', 'poianaPhotoLivingStairs'),
      ],
    },
    {
      id: 'kitchen',
      photos: [photo(CASUTA_DIN_POIANA_SLUG, 'kitchen', 'poianaPhotoKitchen')],
    },
    {
      id: 'bathroom',
      photos: [photo(CASUTA_DIN_POIANA_SLUG, 'bathroom', 'poianaPhotoBathroom')],
    },
    {
      id: 'bedroom',
      photos: [
        photo(CASUTA_DIN_POIANA_SLUG, 'bedroom', 'poianaPhotoBedroom'),
        photo(CASUTA_DIN_POIANA_SLUG, 'bedroom-loft', 'poianaPhotoBedroomLoft'),
      ],
    },
    {
      id: 'views',
      photos: [
        photo(CASUTA_DIN_POIANA_SLUG, 'view-winter', 'poianaPhotoViewWinter'),
        photo(CASUTA_DIN_POIANA_SLUG, 'view-winter-balcony', 'poianaPhotoViewWinterBalcony'),
        photo(CASUTA_DIN_POIANA_SLUG, 'view-sunset', 'poianaPhotoViewSunset'),
      ],
    },
  ],
}

const casutaDeHobbit = {
  slug: CASUTA_DE_HOBBIT_SLUG,
  hero: `${mediaBase(CASUTA_DE_HOBBIT_SLUG)}/exterior-day.jpg`,
  cover: `${mediaBase(CASUTA_DE_HOBBIT_SLUG)}/exterior-day.jpg`,
  copy: {
    title: 'stay3Title',
    lead: 'stay3Lead',
    body: 'stay3Body',
    features: 'stay3Features',
    aboutEyebrow: 'cabin3AboutEyebrow',
    aboutTitle: 'cabin3AboutTitle',
    galleryLead: 'cabin3GalleryLead',
    ctaTitle: 'cabin3CtaTitle',
    ctaLead: 'cabin3CtaLead',
  },
  categories: [
    {
      id: 'exterior',
      photos: [
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-day', 'hobbitPhotoExteriorDay'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-front', 'hobbitPhotoExteriorFront'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-facade', 'hobbitPhotoExteriorFacade'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-entrance', 'hobbitPhotoExteriorEntrance'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-path', 'hobbitPhotoExteriorPath'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-warrior', 'hobbitPhotoExteriorWarrior'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-steps', 'hobbitPhotoExteriorSteps'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'exterior-night', 'hobbitPhotoExteriorNight'),
      ],
    },
    {
      id: 'terrace',
      photos: [
        photo(CASUTA_DE_HOBBIT_SLUG, 'terrace-bbq', 'hobbitPhotoTerraceBbq'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'terrace-dining', 'hobbitPhotoTerraceDining'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'terrace-winter', 'hobbitPhotoTerraceWinter'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'garden-hammocks', 'hobbitPhotoGardenHammocks'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'garden-swing', 'hobbitPhotoGardenSwing'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'garden-autumn', 'hobbitPhotoGardenAutumn'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'garden-path', 'hobbitPhotoGardenPath'),
      ],
    },
    {
      id: 'interior',
      photos: [
        photo(CASUTA_DE_HOBBIT_SLUG, 'interior-fireplace', 'hobbitPhotoInteriorFireplace'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'interior-door', 'hobbitPhotoInteriorDoor'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'kitchen', 'hobbitPhotoKitchen'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'kitchen-dining', 'hobbitPhotoKitchenDining'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'kitchen-detail', 'hobbitPhotoKitchenDetail'),
      ],
    },
    {
      id: 'bathroom',
      photos: [photo(CASUTA_DE_HOBBIT_SLUG, 'bathroom', 'hobbitPhotoBathroom')],
    },
    {
      id: 'bedroom',
      photos: [
        photo(CASUTA_DE_HOBBIT_SLUG, 'bedroom-folk', 'hobbitPhotoBedroomFolk'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'bedroom-bunks', 'hobbitPhotoBedroomBunks'),
      ],
    },
    {
      id: 'views',
      photos: [
        photo(CASUTA_DE_HOBBIT_SLUG, 'view-sunset-roses', 'hobbitPhotoViewSunsetRoses'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'view-sunset-lantern', 'hobbitPhotoViewSunsetLantern'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'view-night-lights', 'hobbitPhotoViewNightLights'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'view-meadow', 'hobbitPhotoViewMeadow'),
        photo(CASUTA_DE_HOBBIT_SLUG, 'view-winter', 'hobbitPhotoViewWinter'),
      ],
    },
  ],
}

const GALLERIES = {
  [CASA_DIN_PIATRA_SLUG]: casaDinPiatra,
  [CASUTA_DIN_POIANA_SLUG]: casutaDinPoiana,
  [CASUTA_DE_HOBBIT_SLUG]: casutaDeHobbit,
}

export function galleryForSlug(slug) {
  return GALLERIES[slug] || null
}
