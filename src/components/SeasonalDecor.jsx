/** Seasonal accents: compact header corner mark + full-width footer scenery. */

function TreePine({ className, fill = '#1a3d2a' }) {
  return (
    <svg className={className} viewBox="0 0 40 56" width="40" height="56" aria-hidden="true">
      <path fill={fill} d="M20 2 34 22H28l10 14H26l12 16H2l12-16H0l10-14H6L20 2z" />
      <rect x="17.5" y="48" width="5" height="8" rx="1" fill="#4a3424" />
    </svg>
  )
}

function TreeRound({ className, canopy = '#3f7a48', trunk = '#5a4030' }) {
  return (
    <svg className={className} viewBox="0 0 44 52" width="44" height="52" aria-hidden="true">
      <ellipse cx="22" cy="20" rx="18" ry="16" fill={canopy} />
      <ellipse cx="14" cy="18" rx="8" ry="7" fill="rgba(255,255,255,0.12)" />
      <rect x="19" y="34" width="6" height="16" rx="1.5" fill={trunk} />
    </svg>
  )
}

function TreeBare({ className, fill = '#5c4030' }) {
  return (
    <svg className={className} viewBox="0 0 48 56" width="48" height="56" aria-hidden="true">
      <path
        fill="none"
        d="M23 54V22M23 22c-6-8-14-10-18-8M23 28c5-7 12-9 17-7M23 34c-5-5-11-5-15-2M23 34c6-4 12-3 16 0"
        stroke={fill}
        strokeWidth="2.4"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
      <rect x="20.5" y="40" width="5" height="16" rx="1.5" fill={fill} />
    </svg>
  )
}

function TreeBlossom({ className }) {
  return (
    <svg className={className} viewBox="0 0 44 52" width="44" height="52" aria-hidden="true">
      <ellipse cx="22" cy="20" rx="17" ry="15" fill="#7aa86a" />
      <circle cx="12" cy="14" r="3.2" fill="#f2b6c8" />
      <circle cx="22" cy="10" r="2.8" fill="#f7d0dc" />
      <circle cx="30" cy="16" r="3" fill="#ef9eb6" />
      <circle cx="18" cy="22" r="2.4" fill="#f5c4d2" />
      <circle cx="28" cy="24" r="2.6" fill="#f0a8be" />
      <rect x="19" y="34" width="6" height="16" rx="1.5" fill="#5a4030" />
    </svg>
  )
}

function HeaderAccent({ theme }) {
  if (theme === 'easter') {
    return (
      <div className="season-header season-header--easter" aria-hidden="true">
        <span className="season-rabbit">
          <svg viewBox="0 0 48 40" width="42" height="36">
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
        <span className="season-header-mark season-header-mark--xmas">
          <TreePine className="season-header-tree" fill="#1f4d38" />
          <svg
            className="season-header-gift"
            viewBox="0 0 40 36"
            width="22"
            height="20"
            aria-hidden="true"
          >
            <rect x="6" y="14" width="28" height="18" rx="2" fill="#8b3a3a" />
            <rect x="4" y="8" width="32" height="8" rx="2" fill="#c45c48" />
            <rect x="17.5" y="8" width="5" height="24" fill="#f0d78c" />
            <rect x="4" y="14" width="32" height="4" fill="#f0d78c" />
          </svg>
          <span className="season-flake season-flake--a">❄</span>
          <span className="season-ornament">✦</span>
        </span>
      </div>
    )
  }

  if (theme === 'summer') {
    return (
      <div className="season-header season-header--summer" aria-hidden="true">
        <span className="season-sun">
          <svg viewBox="0 0 40 40" width="36" height="36">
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
        <span className="season-header-mark">
          <TreeBare className="season-header-tree season-header-tree--autumn" fill="#8a5a32" />
          <span className="season-leaf season-leaf--a">🍁</span>
        </span>
      </div>
    )
  }

  return null
}

function FooterAccent({ theme }) {
  if (!theme) return null

  return (
    <div className={`season-footer season-footer--${theme}`} aria-hidden="true">
      <svg
        className="season-footer-ground"
        viewBox="0 0 1440 48"
        preserveAspectRatio="none"
      >
        {theme === 'christmas' && (
          <>
            <path
              fill="rgba(232, 240, 248, 0.95)"
              d="M0 48V20c60-8 120 10 200 4s160-16 280-6 200 14 320 6 220-14 340-4 180 12 300 2V48H0z"
            />
            <path
              fill="rgba(255,255,255,0.85)"
              d="M0 48V28c80-4 140 8 240 2s180-12 300-4 220 10 340 2 200-10 320-2 180 8 240 0V48H0z"
            />
          </>
        )}
        {theme === 'easter' && (
          <>
            <path
              fill="#4f8f55"
              d="M0 48V22c50-4 90 10 160 6s130-16 220-8 150 14 250 6 170-14 280-6 160 12 250 4 160-10 280-2V48H0z"
            />
            <path
              fill="#6aaa62"
              opacity="0.9"
              d="M0 48V30c40 0 80 8 140 4s120-12 200-6 140 12 230 6 150-10 240-4 140 10 230 4 150-8 240-2 140 6 160 0V48H0z"
            />
          </>
        )}
        {theme === 'summer' && (
          <>
            <path
              fill="#5f9e56"
              d="M0 48V24c70-6 130 8 220 2s180-12 300-4 220 12 340 4 240-12 360-2 180 10 220 0V48H0z"
            />
            <path
              fill="#7cb56a"
              opacity="0.92"
              d="M0 48V32c60 0 110 6 190 2s150-10 250-4 180 10 280 4 170-8 270-2 160 8 250 2 140-4 200 0V48H0z"
            />
          </>
        )}
        {theme === 'autumn' && (
          <>
            <path
              fill="#6b4a2e"
              d="M0 48V26c60-6 120 8 210 2s170-12 290-4 210 12 330 4 230-12 350-2 190 10 260 0V48H0z"
            />
            <path
              fill="#8a6238"
              opacity="0.9"
              d="M0 48V34c50 0 100 6 170 2s140-8 230-2 170 8 270 2 160-6 250-2 150 6 230 2 140-4 290 0V48H0z"
            />
          </>
        )}
      </svg>

      <div className="season-footer-trees">
        {theme === 'christmas' && (
          <>
            <TreePine className="season-tree season-tree--sm" fill="#163528" />
            <TreePine className="season-tree season-tree--md" fill="#1f4d38" />
            <TreePine className="season-tree season-tree--lg" fill="#245c42" />
            <TreePine className="season-tree season-tree--md" fill="#1a4030" />
            <TreePine className="season-tree season-tree--sm" fill="#1f4d38" />
            <TreePine className="season-tree season-tree--lg" fill="#163528" />
            <TreePine className="season-tree season-tree--md" fill="#245c42" />
            <TreePine className="season-tree season-tree--sm" fill="#1a4030" />
          </>
        )}
        {theme === 'easter' && (
          <>
            <TreeBlossom className="season-tree season-tree--md" />
            <TreeRound className="season-tree season-tree--sm" canopy="#6aaa62" />
            <TreeBlossom className="season-tree season-tree--lg" />
            <TreeRound className="season-tree season-tree--md" canopy="#7bb56f" />
            <TreeBlossom className="season-tree season-tree--sm" />
            <TreeRound className="season-tree season-tree--lg" canopy="#5f9e56" />
            <TreeBlossom className="season-tree season-tree--md" />
          </>
        )}
        {theme === 'summer' && (
          <>
            <TreeRound className="season-tree season-tree--md" canopy="#3f8f4a" />
            <TreeRound className="season-tree season-tree--lg" canopy="#2f7a3c" />
            <TreeRound className="season-tree season-tree--sm" canopy="#4ea058" />
            <TreeRound className="season-tree season-tree--md" canopy="#358445" />
            <TreeRound className="season-tree season-tree--lg" canopy="#2a6e36" />
            <TreeRound className="season-tree season-tree--sm" canopy="#449a52" />
            <TreeRound className="season-tree season-tree--md" canopy="#3a8a46" />
          </>
        )}
        {theme === 'autumn' && (
          <>
            <TreeRound className="season-tree season-tree--md" canopy="#c4782e" />
            <TreeBare className="season-tree season-tree--sm" fill="#6b4428" />
            <TreeRound className="season-tree season-tree--lg" canopy="#b5451f" />
            <TreeRound className="season-tree season-tree--md" canopy="#d4a017" />
            <TreeBare className="season-tree season-tree--lg" fill="#5c4030" />
            <TreeRound className="season-tree season-tree--sm" canopy="#c45c28" />
            <TreeRound className="season-tree season-tree--md" canopy="#a65a1f" />
            <TreeBare className="season-tree season-tree--sm" fill="#6b4428" />
          </>
        )}
      </div>

      {theme === 'easter' && (
        <div className="season-footer-extras season-footer-extras--eggs">
          <span className="season-egg season-egg--a" />
          <span className="season-egg season-egg--b" />
          <span className="season-egg season-egg--c" />
        </div>
      )}
      {theme === 'summer' && (
        <div className="season-footer-extras season-footer-extras--flowers">
          <span className="season-flower" />
          <span className="season-flower" />
          <span className="season-flower" />
          <span className="season-flower" />
        </div>
      )}
      {theme === 'autumn' && (
        <div className="season-footer-extras season-footer-extras--leaves">
          <span>🍁</span>
          <span>🍂</span>
          <span>🍁</span>
          <span>🍃</span>
          <span>🍂</span>
          <span>🍁</span>
        </div>
      )}
      {theme === 'christmas' && (
        <div className="season-footer-extras season-footer-extras--xmas">
          <span className="season-footer-gift" aria-hidden="true">
            <svg viewBox="0 0 40 36" width="26" height="24">
              <rect x="6" y="14" width="28" height="18" rx="2" fill="#8b3a3a" />
              <rect x="4" y="8" width="32" height="8" rx="2" fill="#c45c48" />
              <rect x="17.5" y="8" width="5" height="24" fill="#f0d78c" />
              <rect x="4" y="14" width="32" height="4" fill="#f0d78c" />
            </svg>
          </span>
          <span>❄</span>
          <span className="season-footer-gift" aria-hidden="true">
            <svg viewBox="0 0 40 36" width="22" height="20">
              <rect x="6" y="14" width="28" height="18" rx="2" fill="#1f4d38" />
              <rect x="4" y="8" width="32" height="8" rx="2" fill="#2f6b4a" />
              <rect x="17.5" y="8" width="5" height="24" fill="#f0d78c" />
              <rect x="4" y="14" width="32" height="4" fill="#f0d78c" />
            </svg>
          </span>
          <span>❄</span>
          <span className="season-footer-gift" aria-hidden="true">
            <svg viewBox="0 0 40 36" width="24" height="22">
              <rect x="6" y="14" width="28" height="18" rx="2" fill="#7a2e2e" />
              <rect x="4" y="8" width="32" height="8" rx="2" fill="#b84545" />
              <rect x="17.5" y="8" width="5" height="24" fill="#e8c96a" />
              <rect x="4" y="14" width="32" height="4" fill="#e8c96a" />
            </svg>
          </span>
        </div>
      )}
    </div>
  )
}

export function SeasonalHeaderDecor({ theme }) {
  if (!theme) return null
  return <HeaderAccent theme={theme} />
}

export function SeasonalFooterDecor({ theme }) {
  if (!theme) return null
  return <FooterAccent theme={theme} />
}
