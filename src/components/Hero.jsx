import { useEffect, useMemo, useState } from 'react'
import { slidesForSeason } from '../data/heroSlides.js'

const INTERVAL_MS = 6500

function mediaUrl(relPath) {
  if (!relPath) return ''
  return `${import.meta.env.BASE_URL}media/${String(relPath).replace(/^\/+/, '')}`.replace(
    /\/{2,}/g,
    '/',
  )
}

export default function Hero({ t, season }) {
  const seasonal = slidesForSeason(season)
  const [principalSrc, setPrincipalSrc] = useState(null)
  const [index, setIndex] = useState(0)
  const [reduced, setReduced] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    const url = `${import.meta.env.BASE_URL}api/site.php`.replace(/\/{2,}/g, '/')
    fetch(url, {
      signal: controller.signal,
      cache: 'no-store',
      headers: { 'Cache-Control': 'no-cache', Pragma: 'no-cache' },
    })
      .then((r) => r.json())
      .then((data) => {
        if (data?.ok && data.homepage_hero_image) {
          setPrincipalSrc(mediaUrl(data.homepage_hero_image))
        } else {
          setPrincipalSrc(null)
        }
      })
      .catch(() => {
        /* keep seasonal only */
      })
    return () => controller.abort()
  }, [])

  const slides = useMemo(() => {
    if (!principalSrc) return seasonal
    const principal = { src: principalSrc, altKey: 'heroTitle' }
    const rest = seasonal.filter((s) => s.src !== principalSrc)
    return [principal, ...rest]
  }, [principalSrc, seasonal])

  useEffect(() => {
    setIndex(0)
  }, [season, principalSrc])

  useEffect(() => {
    try {
      setReduced(window.matchMedia('(prefers-reduced-motion: reduce)').matches)
    } catch {
      setReduced(false)
    }
  }, [])

  useEffect(() => {
    if (reduced || slides.length < 2) return undefined
    const id = window.setInterval(() => {
      setIndex((i) => (i + 1) % slides.length)
    }, INTERVAL_MS)
    return () => window.clearInterval(id)
  }, [slides.length, reduced, principalSrc, season])

  return (
    <section className="hero" id="top" aria-labelledby="hero-title">
      <div className="hero-media" aria-hidden="true">
        {slides.map((slide, i) => (
          <div
            key={`${slide.src}-${i}`}
            className={`hero-slide${i === index ? ' is-active' : ''}`}
            style={{ backgroundImage: `url(${slide.src})` }}
          />
        ))}
        <div className="hero-overlay" />
      </div>

      <div className="hero-content">
        <p className="hero-status reveal" style={{ '--delay': '80ms' }}>
          <span className="hero-status-dot" />
          {t.status}
        </p>
        <p className="hero-eyebrow reveal" style={{ '--delay': '160ms' }}>
          {t.heroEyebrow}
        </p>
        <h1 id="hero-title" className="hero-title reveal" style={{ '--delay': '220ms' }}>
          {t.heroTitle}
        </h1>
        <p className="hero-subtitle reveal" style={{ '--delay': '300ms' }}>
          {t.heroSubtitle}
        </p>
        <div className="hero-actions reveal" style={{ '--delay': '380ms' }}>
          <a className="btn btn-primary" href="#contact">
            {t.ctaContact}
          </a>
          <a className="btn btn-ghost" href="#stays">
            {t.ctaExplore}
          </a>
        </div>
      </div>

      {slides.length > 1 && (
        <div className="hero-dots" role="tablist" aria-label={t.heroCarouselLabel}>
          {slides.map((slide, i) => (
            <button
              key={`dot-${slide.src}-${i}`}
              type="button"
              role="tab"
              aria-selected={i === index}
              aria-label={t[slide.altKey] || `${i + 1}`}
              className={`hero-dot${i === index ? ' is-active' : ''}`}
              onClick={() => setIndex(i)}
            />
          ))}
        </div>
      )}

      <a className="hero-scroll" href="#stays" aria-label={t.ctaExplore}>
        <span />
      </a>
    </section>
  )
}
