import { useInView } from '../hooks/useInView.js'
import Logo from './Logo.jsx'

export default function About({ t }) {
  const [ref, visible] = useInView({ threshold: 0.2 })

  return (
    <section
      id="about"
      ref={ref}
      className={`section about${visible ? ' is-visible' : ''}`}
      aria-labelledby="about-title"
    >
      <div className="about-media">
        <div className="about-frame">
          <Logo className="logo-mark--about" title={t.brand} />
          <div className="about-badge">
            <strong>{t.status}</strong>
            <span>{t.brandShort}</span>
          </div>
        </div>
      </div>

      <div className="about-copy">
        <p className="eyebrow">{t.aboutEyebrow}</p>
        <h2 id="about-title">{t.aboutTitle}</h2>
        <p className="section-lead">{t.aboutLead}</p>
        <p>{t.aboutBody}</p>
        <a className="text-link" href="#contact">
          {t.ctaContact} →
        </a>
      </div>
    </section>
  )
}
