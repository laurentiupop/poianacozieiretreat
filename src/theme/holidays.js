/** Holiday windows: ±2 days around Christmas and Orthodox Easter (RO). */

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

function inWindow(today, center, days = 2) {
  const t = startOfDay(today).getTime()
  const from = addDays(center, -days).getTime()
  const to = addDays(center, days).getTime()
  return t >= from && t <= to
}

/**
 * @returns {'christmas' | 'easter' | null}
 */
export function activeHolidayGreeting(date = new Date()) {
  const y = date.getFullYear()
  if (inWindow(date, christmasDate(y), 2)) return 'christmas'
  // early January can still be in Christmas window of previous year
  if (inWindow(date, christmasDate(y - 1), 2)) return 'christmas'
  if (inWindow(date, orthodoxEaster(y), 2)) return 'easter'
  return null
}
