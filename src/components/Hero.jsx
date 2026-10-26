export default function Hero({ t }) {
  return (
    <section className="hero" id="top" aria-labelledby="hero-title">
      <div className="hero-media" aria-hidden="true">
        <div className="hero-image" />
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
          <a className="btn btn-ghost" href="#about">
            {t.ctaExplore}
          </a>
        </div>
      </div>

      <a className="hero-scroll" href="#about" aria-label={t.ctaExplore}>
        <span />
      </a>
    </section>
  )
}
