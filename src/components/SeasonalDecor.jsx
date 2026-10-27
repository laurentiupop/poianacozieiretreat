/** Subtle seasonal accents for header (top) and footer (bottom). */

function HeaderAccent({ theme }) {
  if (theme === 'easter') {
    return (
      <div className="season-header season-header--easter" aria-hidden="true">
        <span className="season-rabbit">
          <svg viewBox="0 0 48 40" width="40" height="34">
            <ellipse cx="18" cy="12" rx="3.2" ry="9" fill="#f4efe6" transform="rotate(-12 18 12)" />
            <ellipse cx="26" cy="12" rx="3.2" ry="9" fill="#f4efe6" transform="rotate(12 26 12)" />
            <ellipse cx="18" cy="11" rx="1.4" ry="5.5" fill="#f0c4d4" transform="rotate(-12 18 11)" />
            <ellipse cx="26" cy="11" rx="1.4" ry="5.5" fill="#f0c4d4" transform="rotate(12 26 11)" />
            <ellipse cx="22" cy="24" rx="10" ry="8.5" fill="#f7f2ea" />
            <circle cx="18.5" cy="23" r="1.1" fill="#3a342e" />
            <circle cx="25.5" cy="23" r="1.1" fill="#3a342e" />
            <ellipse cx="22" cy="26.5" rx="1.4" ry="1" fill="#e8a0b4" />
            <ellipse cx="31" cy="28" rx="3.5" ry="3" fill="#f7f2ea" />
          </svg>
        </span>
      </div>
    )
  }

  if (theme === 'christmas') {
    return (
      <div className="season-header season-header--christmas" aria-hidden="true">
        <span className="season-flake season-flake--a">❄</span>
        <span className="season-flake season-flake--b">❄</span>
        <span className="season-ornament">✦</span>
      </div>
    )
  }

  if (theme === 'summer') {
    return (
      <div className="season-header season-header--summer" aria-hidden="true">
        <span className="season-sun">
          <svg viewBox="0 0 40 40" width="34" height="34">
            <circle cx="20" cy="20" r="7" fill="#f5c84c" />
            <g stroke="#f5c84c" strokeWidth="2" strokeLinecap="round">
              <path d="M20 3v5M20 32v5M3 20h5M32 20h5M8 8l3.5 3.5M28.5 28.5L32 32M32 8l-3.5 3.5M8 32l3.5-3.5" />
            </g>
          </svg>
        </span>
      </div>
    )
  }

  if (theme === 'autumn') {
    return (
      <div className="season-header season-header--autumn" aria-hidden="true">
        <span className="season-leaf season-leaf--a">🍁</span>
        <span className="season-leaf season-leaf--b">🍂</span>
      </div>
    )
  }

  return null
}

function FooterAccent({ theme }) {
  if (theme === 'easter') {
    return (
      <div className="season-footer season-footer--easter" aria-hidden="true">
        <svg className="season-grass" viewBox="0 0 1200 48" preserveAspectRatio="none">
          <path
            fill="#4f8f55"
            d="M0 48V28c20-2 28 8 48 6s28-14 52-8 24 12 48 8 30-16 52-10 26 14 50 8 28-12 50-6 24 10 48 6 30-14 52-8 26 12 50 8 28-10 48-4 24 8 48 4 30-12 52-6 26 10 50 6 28-8 48-2 24 6 48 2 20-4 40 0v18H0z"
          />
          <path
            fill="#6aaa62"
            opacity="0.85"
            d="M0 48V34c18 0 26 6 44 4s26-10 46-6 22 10 44 6 26-12 46-8 24 10 44 6 26-8 44-4 22 8 44 4 26-10 46-6 24 8 44 4 26-6 44-2 22 6 44 2 20-4 36 0v14H0z"
          />
        </svg>
      </div>
    )
  }

  if (theme === 'christmas') {
    return (
      <div className="season-footer season-footer--christmas" aria-hidden="true">
        <svg className="season-snowbank" viewBox="0 0 1200 40" preserveAspectRatio="none">
          <path
            fill="rgba(255,255,255,0.92)"
            d="M0 40V22c40-6 70 8 120 4s80-14 140-6 90 12 150 6 100-14 160-6 90 12 150 6 100-12 150-4 80 10 140 4V40H0z"
          />
        </svg>
      </div>
    )
  }

  if (theme === 'summer') {
    return (
      <div className="season-footer season-footer--summer" aria-hidden="true">
        <svg className="season-meadow" viewBox="0 0 1200 40" preserveAspectRatio="none">
          <path
            fill="#7cb56a"
            d="M0 40V26c30-2 50 6 90 4s70-10 120-4 80 10 140 4 90-10 140-2 80 8 140 0 90-8 140-2 80 8 130 0 70-6 110 0V40H0z"
          />
          <g fill="#e8b84a" opacity="0.9">
            <circle cx="180" cy="22" r="3" />
            <circle cx="420" cy="18" r="2.5" />
            <circle cx="700" cy="20" r="3" />
            <circle cx="980" cy="17" r="2.5" />
          </g>
        </svg>
      </div>
    )
  }

  if (theme === 'autumn') {
    return (
      <div className="season-footer season-footer--autumn" aria-hidden="true">
        <div className="season-fallen">
          <span>🍁</span>
          <span>🍂</span>
          <span>🍁</span>
          <span>🍃</span>
          <span>🍂</span>
        </div>
      </div>
    )
  }

  return null
}

export function SeasonalHeaderDecor({ theme }) {
  if (!theme) return null
  return <HeaderAccent theme={theme} />
}

export function SeasonalFooterDecor({ theme }) {
  if (!theme) return null
  return <FooterAccent theme={theme} />
}
