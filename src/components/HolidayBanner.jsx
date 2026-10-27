import { holidayGreetingKey } from '../theme/holidays.js'

export default function HolidayBanner({ t, holiday = null }) {
  if (!holiday) return null

  const key = holidayGreetingKey(holiday)
  const text = t[key] || t.holidayGreetings

  return (
    <div className={`holiday-banner holiday-banner--${holiday}`} role="status">
      <span className="holiday-banner__text">{text}</span>
    </div>
  )
}
