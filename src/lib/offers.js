import { localeForLang } from '../i18n.js'

export function formatOfferPrice(price, currency, lang) {
  try {
    return new Intl.NumberFormat(localeForLang(lang), {
      style: 'currency',
      currency: currency || 'RON',
      maximumFractionDigits: 0,
    }).format(price)
  } catch {
    return `${price} ${currency || 'RON'}`
  }
}

export function formatOfferDate(iso, lang) {
  if (!iso) return null
  try {
    return new Intl.DateTimeFormat(localeForLang(lang), {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(new Date(`${iso}T12:00:00`))
  } catch {
    return iso
  }
}

export function offersForStay(stay) {
  if (!stay) return []
  if (Array.isArray(stay.offers) && stay.offers.length) return stay.offers
  return (stay.prices || []).filter((p) => p.is_offer)
}
