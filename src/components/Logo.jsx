import { useId } from 'react'

/**
 * Poiana Coziei mark — mountain clearing with a rising sun.
 * "Poiana" = meadow clearing; soft peaks evoke the Cozia range.
 */
export default function Logo({ className = '', title = 'Poiana Coziei Retreat' }) {
  const uid = useId().replace(/:/g, '')
  const sky = `pcr-sky-${uid}`
  const sun = `pcr-sun-${uid}`
  const frame = `pcr-frame-${uid}`

  return (
    <svg
      className={`logo-mark ${className}`.trim()}
      viewBox="0 0 64 64"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      role="img"
      aria-label={title}
    >
      <defs>
        <linearGradient id={sky} x1="32" y1="8" x2="32" y2="40" gradientUnits="userSpaceOnUse">
          <stop stopColor="#9ec4ad" stopOpacity="0.35" />
          <stop offset="1" stopColor="#9ec4ad" stopOpacity="0" />
        </linearGradient>
        <linearGradient id={sun} x1="32" y1="18" x2="32" y2="34" gradientUnits="userSpaceOnUse">
          <stop stopColor="#e8c56a" />
          <stop offset="1" stopColor="#b8943f" />
        </linearGradient>
        <clipPath id={frame}>
          <rect width="64" height="64" rx="16" />
        </clipPath>
      </defs>

      <g clipPath={`url(#${frame})`}>
        <rect width="64" height="64" fill="#0f2a1c" />
        <ellipse cx="32" cy="22" rx="22" ry="16" fill={`url(#${sky})`} className="logo-glow" />

        <path
          className="logo-ridge"
          d="M0 40 C12 28 20 30 28 36 C34 28 42 24 52 30 C58 34 62 36 64 38 V64 H0 Z"
          fill="#163525"
        />

        <path
          className="logo-hills"
          d="M0 46 C10 38 18 40 24 44 C30 36 36 34 42 40 C48 34 56 38 64 44 V64 H0 Z"
          fill="#1f4630"
        />

        <ellipse cx="32" cy="48" rx="14" ry="5" fill="#2f6b4a" opacity="0.85" />

        <circle className="logo-sun" cx="32" cy="28" r="7" fill={`url(#${sun})`} />
        <g className="logo-rays" stroke="#e8c56a" strokeWidth="1.2" strokeLinecap="round" opacity="0.75">
          <path d="M32 14 V17.5" />
          <path d="M32 38.5 V42" />
          <path d="M18 28 H21.5" />
          <path d="M42.5 28 H46" />
          <path d="M22.2 18.2 L24.6 20.6" />
          <path d="M39.4 35.4 L41.8 37.8" />
          <path d="M41.8 18.2 L39.4 20.6" />
          <path d="M24.6 35.4 L22.2 37.8" />
        </g>

        <path
          d="M49 46 C49 42 52 40 52 40 C52 40 55 42 55 46 C55 48 53.5 49 52 49 C50.5 49 49 48 49 46 Z"
          fill="#0a1f14"
          opacity="0.55"
        />
      </g>
    </svg>
  )
}
