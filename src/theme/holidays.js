/** Holiday windows: ±2 days around Christmas, New Year, and Orthodox Easter (RO). */

function startOfDay(d) {
  return new Date(d.getFullYear(), d.getMonth(), d.getDate())
}

function addDays(d, n) {
  const x = new Date(d.getFullYear(), d.getMonth(), d.getDate())
  x.setDate(x.getDate() + n)
  return x
}

/**
 * Orthodox Easter (Gregorian calendar date) for a given year.
 * Julian paschal full moon via Gauss, then +13 days (1900–2099).
 */
export function orthodoxEaster(year) {
  const a = year % 4
  const b = year % 7
  const c = year % 19
  const d = (19 * c + 15) % 30
  const e = (2 * a + 4 * b - d + 34) % 7
  const month = Math.floor((d + e + 114) / 31) // 3 = March, 4 = April (Julian)
  const day = ((d + e + 114) % 31) + 1
  const julian = new Date(year, month - 1, day)
  return addDays(julian, 13)
}

export function christmasDate(year) {
  return new Date(year, 11, 25)
}

export function newYearDate(year) {
  return new Date(year, 0, 1)
}

function inWindow(today, center, days = 2) {
  const t = startOfDay(today).getTime()
  const from = addDays(center, -days).getTime()
  const to = addDays(center, days).getTime()
  return t >= from && t <= to
}

export const HOLIDAY_NAMES = {
  1: 'christmas',
  2: 'newyear',
  3: 'easter',
  christmas: 'christmas',
  xmas: 'christmas',
  craciun: 'christmas',
  newyear: 'newyear',
  nye: 'newyear',
  ny: 'newyear',
  revelion: 'newyear',
  easter: 'easter',
  paste: 'easter',
  paști: 'easter',
}

/** Seasonal theme that matches a holiday force-preview. */
export const HOLIDAY_THEME = {
  christmas: 'christmas',
  newyear: 'christmas',
  easter: 'easter',
}

/**
 * Auto holiday from calendar date (±2 days).
 * Priority when windows overlap (e.g. Dec 31): New Year over Christmas.
 * @returns {'christmas' | 'newyear' | 'easter' | null}
 */
export function activeHolidayGreeting(date = new Date()) {
  const y = date.getFullYear()

  if (inWindow(date, newYearDate(y), 2)) return 'newyear'
  if (inWindow(date, newYearDate(y + 1), 2)) return 'newyear'

  if (inWindow(date, christmasDate(y), 2)) return 'christmas'
  if (inWindow(date, christmasDate(y - 1), 2)) return 'christmas'

  if (inWindow(date, orthodoxEaster(y), 2)) return 'easter'
  return null
}

/**
 * Resolve holiday from ?holiday= (names or 1/2/3), else from date.
 * Examples: holiday=christmas | newyear | easter | 1 | 2 | 3 | xmas | nye | paste
 */
export function resolveHoliday(
  search = typeof window !== 'undefined' ? window.location.search : '',
  date = new Date(),
) {
  const params = new URLSearchParams(search)
  const raw = (params.get('holiday') || '').trim().toLowerCase()
  if (raw) {
    if (HOLIDAY_NAMES[raw]) return HOLIDAY_NAMES[raw]
    const id = Number.parseInt(raw, 10)
    if (HOLIDAY_NAMES[id]) return HOLIDAY_NAMES[id]
  }
  return activeHolidayGreeting(date)
}

export function holidayGreetingKey(holiday) {
  if (holiday === 'christmas') return 'holidayGreetingsChristmas'
  if (holiday === 'newyear') return 'holidayGreetingsNewYear'
  if (holiday === 'easter') return 'holidayGreetingsEaster'
  return 'holidayGreetings'
}
