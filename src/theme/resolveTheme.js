import { HOLIDAY_THEME, resolveHoliday } from './holidays.js'

/** Seasonal themes: 1 christmas, 2 easter, 3 summer, 4 autumn */

export const THEME_IDS = {
  christmas: 1,
  easter: 2,
  summer: 3,
  autumn: 4,
}

export const THEME_NAMES = {
  1: 'christmas',
  2: 'easter',
  3: 'summer',
  4: 'autumn',
  christmas: 'christmas',
  easter: 'easter',
  summer: 'summer',
  autumn: 'autumn',
  winter: 'christmas',
  spring: 'easter',
}

function pad(n) {
  return String(n).padStart(2, '0')
}

function md(month, day) {
  return month * 100 + day
}

/**
 * Auto theme from calendar date when ?theme= is absent.
 * Christmas/winter snow: 1 Dec – 28/29 Feb
 * Easter/spring: 1 Mar – 31 May
 * Summer: 1 Jun – 31 Aug
 * Autumn: 1 Sep – 30 Nov
 */
export function themeFromDate(date = new Date()) {
  const m = date.getMonth() + 1
  const d = date.getDate()
  const key = md(m, d)

  if (key >= md(12, 1) || key <= md(2, 29)) return 'christmas'
  if (key >= md(3, 1) && key <= md(5, 31)) return 'easter'
  if (key >= md(6, 1) && key <= md(8, 31)) return 'summer'
  if (key >= md(9, 1) && key <= md(11, 30)) return 'autumn'
  return 'summer'
}

export function resolveTheme(search = typeof window !== 'undefined' ? window.location.search : '') {
  const params = new URLSearchParams(search)
  const raw = (params.get('theme') || '').trim().toLowerCase()
  if (raw) {
    if (THEME_NAMES[raw]) return THEME_NAMES[raw]
    const id = Number.parseInt(raw, 10)
    if (THEME_NAMES[id]) return THEME_NAMES[id]
  }

  // ?holiday=christmas|newyear|easter also forces the matching season theme
  const holiday = resolveHoliday(search)
  if (holiday && HOLIDAY_THEME[holiday]) return HOLIDAY_THEME[holiday]

  return themeFromDate()
}

export function todayIso() {
  const n = new Date()
  return `${n.getFullYear()}-${pad(n.getMonth() + 1)}-${pad(n.getDate())}`
}
