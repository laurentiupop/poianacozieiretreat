import bg from './i18n/locales/bg.json'
import de from './i18n/locales/de.json'
import el from './i18n/locales/el.json'
import en from './i18n/locales/en.json'
import fr from './i18n/locales/fr.json'
import hu from './i18n/locales/hu.json'
import it from './i18n/locales/it.json'
import ro from './i18n/locales/ro.json'
import sr from './i18n/locales/sr.json'
import zh from './i18n/locales/zh.json'

export const CONTACT_EMAIL = 'contact@poianacozieiretreat.ro'
export const CONTACT_PHONES = [
  { display: '0737017806', tel: '+40737017806' },
  { display: '0764783425', tel: '+40764783425' },
  { display: '0737017805', tel: '+40737017805' },
]
export const CONTACT_PHONE = CONTACT_PHONES[0].display
export const CONTACT_PHONE_TEL = CONTACT_PHONES[0].tel
/** WhatsApp number in international format, digits only (no +). */
export const CONTACT_WHATSAPP = '40737017806'

/** Public social profiles — update if handles change. */
export const SOCIAL_FACEBOOK = 'https://www.facebook.com/casadinpiatrapoiana/'
export const SOCIAL_INSTAGRAM = 'https://www.instagram.com/pensiunea_casa_din_piatra_/'
export const SOCIAL_TIKTOK = 'https://www.tiktok.com/@poianacozieiretreat'

/** Supported UI languages (code → label in native script where helpful). */
export const LANGUAGES = [
  { code: 'ro', label: 'RO', name: 'Română', locale: 'ro-RO' },
  { code: 'en', label: 'EN', name: 'English', locale: 'en-GB' },
  { code: 'it', label: 'IT', name: 'Italiano', locale: 'it-IT' },
  { code: 'hu', label: 'HU', name: 'Magyar', locale: 'hu-HU' },
  { code: 'de', label: 'DE', name: 'Deutsch', locale: 'de-DE' },
  { code: 'fr', label: 'FR', name: 'Français', locale: 'fr-FR' },
  { code: 'zh', label: '中文', name: '中文', locale: 'zh-CN' },
  { code: 'bg', label: 'BG', name: 'Български', locale: 'bg-BG' },
  { code: 'el', label: 'EL', name: 'Ελληνικά', locale: 'el-GR' },
  { code: 'sr', label: 'SR', name: 'Srpski', locale: 'sr-Latn-RS' },
]

export const LANG_CODES = LANGUAGES.map((l) => l.code)

/** Bundled fallback — server files in /i18n/{lang}.json can override at runtime. */
export const translations = {
  ro,
  en,
  it,
  hu,
  de,
  fr,
  zh,
  bg,
  el,
  sr,
}

const STORAGE_KEY = 'pcr_lang'

function i18nUrl(lang) {
  const base = import.meta.env.BASE_URL || '/'
  return `${base}i18n/${lang}.json`.replace(/\/{2,}/g, '/')
}

/**
 * Load locale JSON from the server (admin can regenerate these without a full rebuild).
 * Falls back silently to the bundled copy on network/404 errors.
 */
export async function loadServerTranslations(lang) {
  if (!isSupportedLang(lang)) return false
  try {
    const res = await fetch(`${i18nUrl(lang)}?_=${Date.now()}`, {
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    })
    if (!res.ok) return false
    const data = await res.json()
    if (!data || typeof data !== 'object') return false
    translations[lang] = { ...translations[lang], ...data }
    return true
  } catch {
    return false
  }
}

export async function loadAllServerTranslations() {
  await Promise.all(LANG_CODES.map((code) => loadServerTranslations(code)))
}

export function isSupportedLang(code) {
  return LANG_CODES.includes(code)
}

export function localeForLang(lang) {
  return LANGUAGES.find((l) => l.code === lang)?.locale || 'ro-RO'
}

export function getInitialLang() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY)
    if (isSupportedLang(saved)) return saved
  } catch {
    // ignore
  }
  return 'ro'
}

export function persistLang(lang) {
  if (!isSupportedLang(lang)) return
  try {
    localStorage.setItem(STORAGE_KEY, lang)
  } catch {
    // ignore
  }
}
