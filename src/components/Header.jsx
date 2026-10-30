import { useEffect, useState } from 'react'
import Logo from './Logo.jsx'
import { SeasonalHeaderDecor } from './SeasonalDecor.jsx'

export default function Header({ t, onNavigate, cabinMode = false, theme = null }) {
  const [open, setOpen] = useState(false)
  const [scrolled, setScrolled] = useState(false)

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 24)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => {
    document.body.classList.toggle('nav-open', open)
    return () => document.body.classList.remove('nav-open')
  }, [open])

  function go(section) {
    setOpen(false)
    if (onNavigate) {
      onNavigate(section)
      return
    }
    if (section) {
      document.getElementById(section)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
  }

  return (
    <header
      className={`site-header${scrolled || cabinMode ? ' is-scrolled' : ''}${cabinMode ? ' is-cabin' : ''}`}
    >
      <a
        className="logo"
        href="#top"
        onClick={(e) => {
          e.preventDefault()
          go('top')
        }}
      >
        <Logo className="logo-mark--nav" title={t.brand} />
        <span className="logo-text">{t.brandShort}</span>
      </a>

      <nav className={`site-nav${open ? ' is-open' : ''}`} aria-label="Main">
        <a
          href="#top"
          onClick={(e) => {
            e.preventDefault()
            go('top')
          }}
        >
          {t.navHome}
        </a>
        <a
          href="#stays"
          onClick={(e) => {
            e.preventDefault()
            go('stays')
          }}
        >
          {t.navStay}
        </a>
        <a
          href="#availability"
          onClick={(e) => {
            e.preventDefault()
            go('availability')
          }}
        >
          {t.calEyebrow}
        </a>
        <a
          href="#booking"
          onClick={(e) => {
            e.preventDefault()
            go('booking')
          }}
        >
          {t.bookEyebrow}
        </a>
        <a
          href="#services"
          onClick={(e) => {
            e.preventDefault()
            go('services')
          }}
        >
          {t.navServices}
        </a>
        <a
          href="#explore"
          onClick={(e) => {
            e.preventDefault()
            go('explore')
          }}
        >
          {t.navExplore}
        </a>
        <a
          href="#contact"
          onClick={(e) => {
            e.preventDefault()
            go('contact')
          }}
        >
          {t.navContact}
        </a>
        <a
          href="#location"
          onClick={(e) => {
            e.preventDefault()
            go('location')
          }}
        >
          {t.locationEyebrow}
        </a>
        <a
          className="nav-cta"
          href="#booking"
          onClick={(e) => {
            e.preventDefault()
            go('booking')
          }}
        >
          {t.bookCta}
        </a>
      </nav>

      <div className="header-trailing">
        <SeasonalHeaderDecor theme={theme} />
        <button
          type="button"
          className={`menu-toggle${open ? ' is-open' : ''}`}
          aria-expanded={open}
          aria-label={open ? t.menuClose : t.menuOpen}
          onClick={() => setOpen((v) => !v)}
        >
          <span />
          <span />
          <span />
        </button>
      </div>
    </header>
  )
}
