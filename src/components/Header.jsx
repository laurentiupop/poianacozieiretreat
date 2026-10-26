import { useEffect, useState } from 'react'
import Logo from './Logo.jsx'

export default function Header({ t }) {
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

  function go(hash) {
    setOpen(false)
    if (hash) {
      const el = document.querySelector(hash)
      el?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
  }

  return (
    <header className={`site-header${scrolled ? ' is-scrolled' : ''}`}>
      <a className="logo" href="#top" onClick={() => go('#top')}>
        <Logo className="logo-mark--nav" title={t.brand} />
        <span className="logo-text">{t.brandShort}</span>
      </a>

      <nav className={`site-nav${open ? ' is-open' : ''}`} aria-label="Main">
        <a href="#top" onClick={() => go('#top')}>
          {t.navHome}
        </a>
        <a href="#about" onClick={() => go('#about')}>
          {t.navAbout}
        </a>
        <a href="#stays" onClick={() => go('#stays')}>
          {t.navStay}
        </a>
        <a href="#availability" onClick={() => go('#availability')}>
          {t.calEyebrow}
        </a>
        <a href="#booking" onClick={() => go('#booking')}>
          {t.bookEyebrow}
        </a>
        <a href="#services" onClick={() => go('#services')}>
          {t.navServices}
        </a>
        <a href="#contact" onClick={() => go('#contact')}>
          {t.navContact}
        </a>
        <a className="nav-cta" href="#booking" onClick={() => go('#booking')}>
          {t.bookCta}
        </a>
      </nav>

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
    </header>
  )
}
