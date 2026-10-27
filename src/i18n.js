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
export const CONTACT_PHONE = '0737017806'
export const CONTACT_PHONE_TEL = '+40737017806'
/** WhatsApp number in international format, digits only (no +). */
export const CONTACT_WHATSAPP = '40737017806'

/** Public social profiles — update if handles change. */
export const SOCIAL_FACEBOOK = 'https://www.facebook.com/poianacozieiretreat'
export const SOCIAL_INSTAGRAM = 'https://www.instagram.com/poianacozieiretreat'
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
