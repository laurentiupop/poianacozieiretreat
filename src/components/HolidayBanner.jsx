import { activeHolidayGreeting } from '../theme/holidays.js'

export default function HolidayBanner({ t, date = new Date() }) {
  const holiday = activeHolidayGreeting(date)
  if (!holiday) return null

  return (
    <div className={`holiday-banner holiday-banner--${holiday}`} role="status">
      <span className="holiday-banner__text">{t.holidayGreetings}</span>
    </div>
  )
}
