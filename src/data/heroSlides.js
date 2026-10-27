/** Seasonal hero carousel — peisaje + cabin exteriors by season */

function media(...parts) {
  return `${import.meta.env.BASE_URL}media/${parts.join('/')}`.replace(/\/{2,}/g, '/')
}

function hero(season, name) {
  return media('hero', season, `${name}.jpg`)
}

function cabin(slug, name) {
  return media(slug, `${name}.jpg`)
}

/**
 * Slide sets keyed by seasonal theme (christmas / easter / summer / autumn).
 * Mix of landscape peisaje and accommodation exteriors for that season.
 */
export const HERO_SLIDES = {
  christmas: [
    { src: hero('christmas', 'winter-01'), altKey: 'heroSlideWinterVista' },
    { src: cabin('casa-din-piatra', 'exterior-winter'), altKey: 'heroSlideCasaWinter' },
    { src: hero('christmas', 'winter-02'), altKey: 'heroSlideWinterPines' },
    { src: cabin('casuta-din-poiana', 'view-winter'), altKey: 'heroSlidePoianaWinter' },
    { src: hero('christmas', 'winter-03'), altKey: 'heroSlideWinterValley' },
    { src: cabin('casa-din-piatra', 'exterior-winter-yard'), altKey: 'heroSlideCasaYardWinter' },
    { src: hero('christmas', 'winter-04'), altKey: 'heroSlideWinterForest' },
    { src: cabin('casuta-de-hobbit', 'terrace-winter'), altKey: 'heroSlideHobbitWinter' },
  ],
  easter: [
    { src: hero('easter', 'spring-01'), altKey: 'heroSlideSpringMeadow' },
    { src: cabin('casuta-din-poiana', 'exterior-spring'), altKey: 'heroSlidePoianaSpring' },
    { src: hero('easter', 'spring-02'), altKey: 'heroSlideSpringRidge' },
    { src: cabin('casuta-din-poiana', 'exterior-blossom'), altKey: 'heroSlidePoianaBlossom' },
    { src: hero('easter', 'spring-03'), altKey: 'heroSlideSpringValley' },
    { src: cabin('casuta-din-poiana', 'exterior-dusk'), altKey: 'heroSlidePoianaDusk' },
    { src: cabin('casa-din-piatra', 'view-dusk'), altKey: 'heroSlideCasaDusk' },
    { src: cabin('casa-din-piatra', 'terrace-garden'), altKey: 'heroSlideCasaGarden' },
  ],
  summer: [
    { src: hero('summer', 'summer-01'), altKey: 'heroSlideSummerValley' },
    { src: cabin('casa-din-piatra', 'exterior-day'), altKey: 'heroSlideCasaDay' },
    { src: hero('summer', 'summer-02'), altKey: 'heroSlideSummerMeadow' },
    { src: cabin('casuta-de-hobbit', 'exterior-day'), altKey: 'heroSlideHobbitDay' },
    { src: cabin('casuta-din-poiana', 'exterior-roses'), altKey: 'heroSlidePoianaRoses' },
    { src: cabin('casa-din-piatra', 'view-sunset'), altKey: 'heroSlideCasaSunset' },
    { src: cabin('casuta-de-hobbit', 'garden-hammocks'), altKey: 'heroSlideHobbitHammocks' },
    { src: cabin('casa-din-piatra', 'exterior-front'), altKey: 'heroSlideCasaFront' },
  ],
  autumn: [
    { src: hero('autumn', 'autumn-01'), altKey: 'heroSlideAutumnVista' },
    { src: cabin('casuta-de-hobbit', 'garden-autumn'), altKey: 'heroSlideHobbitAutumn' },
    { src: hero('autumn', 'autumn-02'), altKey: 'heroSlideAutumnCliff' },
    { src: hero('autumn', 'autumn-03'), altKey: 'heroSlideAutumnRocks' },
    { src: hero('autumn', 'autumn-04'), altKey: 'heroSlideAutumnMountains' },
    { src: hero('autumn', 'autumn-05'), altKey: 'heroSlideAutumnGorge' },
    { src: hero('autumn', 'autumn-06'), altKey: 'heroSlideAutumnBirch' },
    { src: hero('autumn', 'autumn-07'), altKey: 'heroSlideAutumnMeadow' },
  ],
}

/** Fallback when date falls outside a named season (e.g. early May). */
export const HERO_FALLBACK_SEASON = 'summer'

export function slidesForSeason(season) {
  if (season && HERO_SLIDES[season]) return HERO_SLIDES[season]
  return HERO_SLIDES[HERO_FALLBACK_SEASON]
}
