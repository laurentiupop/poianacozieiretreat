import { useEffect, useState } from 'react'
import { slidesForSeason } from '../data/heroSlides.js'

const INTERVAL_MS = 6500

export default function Hero({ t, season }) {
  const slides = slidesForSeason(season)
  const [index, setIndex] = useState(0)
  const [reduced, setReduced] = useState(false)

  useEffect(() => {
    setIndex(0)
  }, [season])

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
  }, [slides.length, reduced])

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
              key={`dot-${slide.src}`}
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

      <a className="hero-scroll" href="#about" aria-label={t.ctaExplore}>
        <span />
      </a>
    </section>
  )
}
