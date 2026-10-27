/** Google Business / Maps place for Poiana Coziei Retreat (Casa din Piatră listing). */

export const GOOGLE_PLACE = {
  name: 'Pensiunea Casa din Piatra',
  address: 'Poiana, Perișani, Vâlcea, România',
  lat: 45.337031,
  lng: 24.45951,
  rating: 5,
  reviewCount: 383,
  /** Short share link provided by the owners */
  shareUrl: 'https://share.google/IcQNgmQBE6omzianR',
  mapsUrl:
    'https://www.google.com/maps/place/Pensiunea+Casa+din+Piatra/@45.337031,24.45951,17z/data=!3m1!4b1!4m6!3m5!1s0x474d21c38d598833:0x4f21bb3fa282cdc4!8m2!3d45.337031!4d24.45951!16s%2Fg%2F11fxwbty1j',
  /** Open reviews panel on Google Maps */
  reviewsUrl:
    'https://www.google.com/maps/place/Pensiunea+Casa+din+Piatra/@45.337031,24.45951,17z/data=!4m8!3m7!1s0x474d21c38d598833:0x4f21bb3fa282cdc4!8m2!3d45.337031!4d24.45951!9m1!1b1!16s%2Fg%2F11fxwbty1j?hl=ro&entry=ttu',
  /** Write-a-review deep link (Maps feature id) */
  writeReviewUrl:
    'https://www.google.com/maps/place/Pensiunea+Casa+din+Piatra/@45.337031,24.45951,17z/data=!4m6!3m5!1s0x474d21c38d598833:0x4f21bb3fa282cdc4!8m2!3d45.337031!4d24.45951!16s%2Fg%2F11fxwbty1j?authuser=0&hl=ro&entry=ttu#lrd=0x474d21c38d598833:0x4f21bb3fa282cdc4,3',
}

/** Embeddable map (no API key). */
export function googleMapsEmbedSrc(lang = 'ro') {
  const hl = lang === 'ro' ? 'ro' : 'en'
  const q = `${GOOGLE_PLACE.lat},${GOOGLE_PLACE.lng}`
  return `https://maps.google.com/maps?q=${encodeURIComponent(q)}&hl=${hl}&z=15&output=embed`
}
