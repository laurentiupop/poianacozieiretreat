import { useEffect, useState } from 'react'
import Preloader from './components/Preloader.jsx'
import TopBar from './components/TopBar.jsx'
import Header from './components/Header.jsx'
import Hero from './components/Hero.jsx'
import About from './components/About.jsx'
import Accommodations from './components/Accommodations.jsx'
import AvailabilityCalendar from './components/AvailabilityCalendar.jsx'
import BookingRequest from './components/BookingRequest.jsx'
import Services from './components/Services.jsx'
import Contact from './components/Contact.jsx'
import Footer from './components/Footer.jsx'
import {
  getInitialLang,
  persistLang,
  translations,
} from './i18n.js'

const fallbackStays = (t) => [
  { id: 1, slug: 'casa-din-piatra', name: t.stay1Title, prices: [] },
  { id: 2, slug: 'casuta-din-poiana', name: t.stay2Title, prices: [] },
  { id: 3, slug: 'casuta-de-hobbit', name: t.stay3Title, prices: [] },
]

export default function App() {
  const [lang, setLang] = useState(getInitialLang)
  const [ready, setReady] = useState(false)
  const [contentKey, setContentKey] = useState(0)
  const [stays, setStays] = useState(() => fallbackStays(translations[getInitialLang()]))
  const [selectedStayId, setSelectedStayId] = useState(null)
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

  useEffect(() => {
    const url = `${import.meta.env.BASE_URL}api/accommodations.php?lang=${lang}`.replace(
      /\/{2,}/g,
      '/',
    )
    fetch(url)
      .then((r) => r.json())
      .then((data) => {
        if (data?.ok && Array.isArray(data.items) && data.items.length) {
          setStays(data.items)
          setSelectedStayId((prev) => prev || data.items[0].id)
        } else {
          const fb = fallbackStays(translations[lang])
          setStays(fb)
          setSelectedStayId((prev) => prev || fb[0].id)
        }
      })
      .catch(() => {
        const fb = fallbackStays(translations[lang])
        setStays(fb)
        setSelectedStayId((prev) => prev || fb[0].id)
      })
  }, [lang])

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
          <Accommodations
            t={t}
            lang={lang}
            stays={stays}
            onBookStay={setSelectedStayId}
          />
          <AvailabilityCalendar
            t={t}
            lang={lang}
            stays={stays}
            selectedId={selectedStayId}
            onSelectStay={setSelectedStayId}
          />
          <BookingRequest
            t={t}
            lang={lang}
            stays={stays}
            selectedId={selectedStayId}
            onSelectStay={setSelectedStayId}
          />
          <Services t={t} />
          <Contact lang={lang} t={t} />
        </main>
        <Footer t={t} />
      </div>
    </div>
  )
}
