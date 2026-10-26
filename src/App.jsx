import { useEffect, useState } from 'react'
import Preloader from './components/Preloader.jsx'
import TopBar from './components/TopBar.jsx'
import Header from './components/Header.jsx'
import Hero from './components/Hero.jsx'
import About from './components/About.jsx'
import Accommodations from './components/Accommodations.jsx'
import Services from './components/Services.jsx'
import Contact from './components/Contact.jsx'
import Footer from './components/Footer.jsx'
import {
  getInitialLang,
  persistLang,
  translations,
} from './i18n.js'

export default function App() {
  const [lang, setLang] = useState(getInitialLang)
  const [ready, setReady] = useState(false)
  const [contentKey, setContentKey] = useState(0)
  const t = translations[lang]

  useEffect(() => {
    document.documentElement.lang = lang
    document.title = t.brand
    const meta = document.querySelector('meta[name="description"]')
    if (meta) meta.setAttribute('content', t.metaDescription)
    persistLang(lang)
  }, [lang, t])

  useEffect(() => {
    const id = window.setTimeout(() => setReady(true), 200)
    return () => window.clearTimeout(id)
  }, [])

  function changeLang(next) {
    if (next === lang) return
    setLang(next)
    setContentKey((k) => k + 1)
  }

  return (
    <div className={ready ? 'app is-ready' : 'app'}>
      <Preloader brand={t.brand} />
      <TopBar lang={lang} onLangChange={changeLang} t={t} />
      <Header t={t} />

      <div key={contentKey} className="lang-fade">
        <main>
          <Hero t={t} />
          <About t={t} />
          <Accommodations t={t} />
          <Services t={t} />
          <Contact lang={lang} t={t} />
        </main>
        <Footer t={t} />
      </div>
    </div>
  )
}
