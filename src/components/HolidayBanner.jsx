import { holidayGreetingKey } from '../theme/holidays.js'

function GiftBox({ className, lid = '#c45c48', box = '#8b3a3a', ribbon = '#f0d78c' }) {
  return (
    <svg className={className} viewBox="0 0 40 36" width="28" height="26" aria-hidden="true">
      <rect x="6" y="14" width="28" height="18" rx="2" fill={box} />
      <rect x="4" y="8" width="32" height="8" rx="2" fill={lid} />
      <rect x="17.5" y="8" width="5" height="24" fill={ribbon} />
      <rect x="4" y="14" width="32" height="4" fill={ribbon} />
      <path
        d="M20 8c-4-6-10-5-10-1 0 2.5 3 4 10 5 7-1 10-2.5 10-5 0-4-6-5-10 1z"
        fill={ribbon}
        opacity="0.95"
      />
    </svg>
  )
}

function Snowflake({ className }) {
  return (
    <svg className={className} viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
      <g stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" fill="none">
        <path d="M12 2v20M4.5 6.5l15 11M4.5 17.5l15-11" />
        <path d="M12 5l2-2M12 5l-2-2M12 19l2 2M12 19l-2 2" />
      </g>
    </svg>
  )
}

function Sparkle({ className }) {
  return (
    <svg className={className} viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
      <path
        fill="currentColor"
        d="M12 2l1.4 6.1L20 10l-6.6 1.9L12 18l-1.4-6.1L4 10l6.6-1.9L12 2z"
      />
    </svg>
  )
}

function Egg({ className, fill = '#f2b6c8' }) {
  return (
    <svg className={className} viewBox="0 0 20 26" width="14" height="18" aria-hidden="true">
      <ellipse cx="10" cy="14" rx="8" ry="11" fill={fill} />
      <ellipse cx="10" cy="11" rx="4.5" ry="2" fill="rgba(255,255,255,0.35)" />
    </svg>
  )
}

function DecorLeft({ holiday }) {
  if (holiday === 'christmas') {
    return (
      <span className="holiday-banner__decor holiday-banner__decor--left" aria-hidden="true">
        <GiftBox className="holiday-gift holiday-gift--a" />
        <Snowflake className="holiday-flake holiday-flake--a" />
        <GiftBox
          className="holiday-gift holiday-gift--b"
          lid="#2f6b4a"
          box="#1f4d38"
          ribbon="#f5e6b8"
        />
      </span>
    )
  }
  if (holiday === 'newyear') {
    return (
      <span className="holiday-banner__decor holiday-banner__decor--left" aria-hidden="true">
        <Sparkle className="holiday-sparkle holiday-sparkle--a" />
        <Sparkle className="holiday-sparkle holiday-sparkle--b" />
      </span>
    )
  }
  return (
    <span className="holiday-banner__decor holiday-banner__decor--left" aria-hidden="true">
      <Egg className="holiday-egg holiday-egg--a" fill="#f2b6c8" />
      <Egg className="holiday-egg holiday-egg--b" fill="#8ebdd9" />
    </span>
  )
}

function DecorRight({ holiday }) {
  if (holiday === 'christmas') {
    return (
      <span className="holiday-banner__decor holiday-banner__decor--right" aria-hidden="true">
        <Snowflake className="holiday-flake holiday-flake--b" />
        <GiftBox
          className="holiday-gift holiday-gift--c"
          lid="#b84545"
          box="#7a2e2e"
          ribbon="#e8c96a"
        />
        <span className="holiday-banner__berry">●</span>
        <Snowflake className="holiday-flake holiday-flake--c" />
      </span>
    )
  }
  if (holiday === 'newyear') {
    return (
      <span className="holiday-banner__decor holiday-banner__decor--right" aria-hidden="true">
        <Sparkle className="holiday-sparkle holiday-sparkle--c" />
        <span className="holiday-banner__year">✦</span>
      </span>
    )
  }
  return (
    <span className="holiday-banner__decor holiday-banner__decor--right" aria-hidden="true">
      <Egg className="holiday-egg holiday-egg--c" fill="#e0c46a" />
      <Egg className="holiday-egg holiday-egg--d" fill="#7bb56f" />
    </span>
  )
}

export default function HolidayBanner({ t, holiday = null }) {
  if (!holiday) return null

  const key = holidayGreetingKey(holiday)
  const text = t[key] || t.holidayGreetings

  return (
    <div className={`holiday-banner holiday-banner--${holiday}`} role="status">
      <div className="holiday-banner__shine" aria-hidden="true" />
      <DecorLeft holiday={holiday} />
      <span className="holiday-banner__text">{text}</span>
      <DecorRight holiday={holiday} />
    </div>
  )
}
