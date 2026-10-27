import { useEffect, useState } from 'react'
import Preloader from './components/Preloader.jsx'
import TopBar from './components/TopBar.jsx'
import Header from './components/Header.jsx'
import Hero from './components/Hero.jsx'
import About from './components/About.jsx'
import Accommodations from './components/Accommodations.jsx'
import Offers from './components/Offers.jsx'
import CabinOfferTags from './components/CabinOfferTags.jsx'
import OfferModal from './components/OfferModal.jsx'
import BackToTop from './components/BackToTop.jsx'
import AvailabilityCalendar from './components/AvailabilityCalendar.jsx'
import BookingRequest from './components/BookingRequest.jsx'
import Services from './components/Services.jsx'
import FacilityTeaser from './components/FacilityTeaser.jsx'
import Contact from './components/Contact.jsx'
import Footer from './components/Footer.jsx'
import CabinPage from './components/CabinPage.jsx'
import FacilityPage from './components/FacilityPage.jsx'
import SeasonalAtmosphere from './components/SeasonalAtmosphere.jsx'
import HolidayBanner from './components/HolidayBanner.jsx'
import { galleryForSlug } from './data/cabins.js'
import { facilityForSlug } from './data/facilities.js'
import { resolveTheme } from './theme/resolveTheme.js'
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

function parseRoute(hash = window.location.hash) {
  const raw = (hash || '').replace(/^#/, '').replace(/^\/+/, '')
  const stayMatch = raw.match(/^stay\/([\w-]+)/)
  if (stayMatch && galleryForSlug(stayMatch[1])) {
    return { view: 'cabin', slug: stayMatch[1], section: null }
  }
  const facilityMatch = raw.match(/^facility\/([\w-]+)/)
  if (facilityMatch && facilityForSlug(facilityMatch[1])) {
    return { view: 'facility', slug: facilityMatch[1], section: null }
  }
  const section =
    raw && !raw.startsWith('stay/') && !raw.startsWith('facility/')
      ? raw.split(/[/?]/)[0]
      : null
  return { view: 'home', slug: null, section: section || null }
}

export default function App() {
  const [lang, setLang] = useState(getInitialLang)
  const [ready, setReady] = useState(false)
  const [contentKey, setContentKey] = useState(0)
  const [stays, setStays] = useState(() => fallbackStays(translations[getInitialLang()]))
  const [selectedStayId, setSelectedStayId] = useState(null)
  const [bookingDates, setBookingDates] = useState({ checkIn: '', checkOut: '' })
  const [seasonTheme, setSeasonTheme] = useState(() => resolveTheme())
  const [route, setRoute] = useState(() => parseRoute())
  const [offerModal, setOfferModal] = useState(null)
  const t = translations[lang]

  useEffect(() => {
    const syncTheme = () => setSeasonTheme(resolveTheme())
    syncTheme()
    window.addEventListener('popstate', syncTheme)
    return () => window.removeEventListener('popstate', syncTheme)
  }, [])

  useEffect(() => {
    document.documentElement.lang = lang
    const cabinGallery = route.view === 'cabin' ? galleryForSlug(route.slug) : null
    const facilityGallery =
      route.view === 'facility' ? facilityForSlug(route.slug) : null
    const pageTitle = cabinGallery
      ? t[cabinGallery.copy.title]
      : facilityGallery
        ? t[facilityGallery.copy.title]
        : null
    document.title = pageTitle ? `${pageTitle} · ${t.brand}` : t.brand
    const meta = document.querySelector('meta[name="description"]')
    if (meta) meta.setAttribute('content', t.metaDescription)
    persistLang(lang)
  }, [lang, t, route])

  useEffect(() => {
    const id = window.setTimeout(() => setReady(true), 200)
    return () => window.clearTimeout(id)
  }, [])

  useEffect(() => {
    const onHash = () => setRoute(parseRoute())
    window.addEventListener('hashchange', onHash)
    return () => window.removeEventListener('hashchange', onHash)
  }, [])

  useEffect(() => {
    if (route.view !== 'home' || !route.section) return
    const el = document.getElementById(route.section)
    if (el) {
      window.requestAnimationFrame(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' })
      })
    }
  }, [route])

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

  function goHome(section) {
    const hash = section ? `#${section}` : '#top'
    if (window.location.hash === hash) {
      setRoute(parseRoute(hash))
      if (section) {
        document.getElementById(section)?.scrollIntoView({ behavior: 'smooth' })
      } else {
        window.scrollTo({ top: 0, behavior: 'smooth' })
      }
    } else {
      window.location.hash = hash
    }
  }

  function openCabin(slug) {
    window.location.hash = `stay/${slug}`
  }

  function openFacility(slug) {
    window.location.hash = `facility/${slug}`
  }

  function bookStay(stayId) {
    setSelectedStayId(stayId)
    goHome('booking')
  }

  function openOffer(stay, offer) {
    if (!stay || !offer) return
    setOfferModal({ stay, offer })
  }

  const cabinGallery = route.view === 'cabin' ? galleryForSlug(route.slug) : null
  const cabinStay =
    route.view === 'cabin'
      ? stays.find((s) => s.slug === route.slug) || {
          id: selectedStayId,
          slug: route.slug,
          name: cabinGallery ? t[cabinGallery.copy.title] : route.slug,
          prices: [],
        }
      : null

  const detailMode = route.view === 'cabin' || route.view === 'facility'

  return (
    <div
      className={`app${ready ? ' is-ready' : ''}${seasonTheme ? ` theme-${seasonTheme}` : ''}`}
    >
      <Preloader brand={t.brand} />
      <SeasonalAtmosphere theme={seasonTheme} />
      <TopBar lang={lang} onLangChange={changeLang} t={t} />
      <Header t={t} onNavigate={goHome} cabinMode={detailMode} theme={seasonTheme} />
      <HolidayBanner t={t} />

      <div key={contentKey} className="lang-fade">
        {route.view === 'cabin' ? (
          <CabinPage
            slug={route.slug}
            stay={cabinStay}
            t={t}
            lang={lang}
            onBack={() => goHome('stays')}
            onBook={bookStay}
            onOpenOffer={openOffer}
          />
        ) : route.view === 'facility' ? (
          <FacilityPage
            slug={route.slug}
            t={t}
            onBack={() => goHome('experiences')}
            onBook={() => bookStay(selectedStayId)}
          />
        ) : (
          <main>
            <Hero t={t} season={seasonTheme} />
            <About t={t} />
            <Accommodations
              t={t}
              lang={lang}
              stays={stays}
              onBookStay={setSelectedStayId}
              onOpenStay={openCabin}
              onOpenOffer={openOffer}
            />
            <Offers
              t={t}
              lang={lang}
              stays={stays}
              onBookStay={bookStay}
              onOpenStay={openCabin}
              onOpenOffer={openOffer}
            />
            <FacilityTeaser t={t} onOpen={openFacility} />
            <AvailabilityCalendar
              t={t}
              lang={lang}
              stays={stays}
              selectedId={selectedStayId}
              onSelectStay={setSelectedStayId}
              checkIn={bookingDates.checkIn}
              checkOut={bookingDates.checkOut}
              onDatesChange={setBookingDates}
            />
            <BookingRequest
              t={t}
              lang={lang}
              stays={stays}
              selectedId={selectedStayId}
              onSelectStay={setSelectedStayId}
              checkIn={bookingDates.checkIn}
              checkOut={bookingDates.checkOut}
              onDatesChange={setBookingDates}
            />
            <Services t={t} onOpenFacility={openFacility} />
            <Contact lang={lang} t={t} />
            <CabinOfferTags
              t={t}
              lang={lang}
              stays={stays}
              onOpenOffer={openOffer}
            />
          </main>
        )}
        <Footer t={t} theme={seasonTheme} />
      </div>

      <OfferModal
        open={Boolean(offerModal)}
        stay={offerModal?.stay}
        offer={offerModal?.offer}
        t={t}
        lang={lang}
        onClose={() => setOfferModal(null)}
        onBook={bookStay}
        onOpenStay={openCabin}
      />
      <BackToTop
        t={t}
        onGoTop={() => {
          if (route.view !== 'home') {
            goHome()
            return
          }
          window.scrollTo({ top: 0, behavior: 'smooth' })
          if (window.location.hash && window.location.hash !== '#top') {
            window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}#top`)
          }
        }}
      />
    </div>
  )
}
