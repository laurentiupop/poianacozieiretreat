import { useEffect, useState } from 'react'
import Preloader from './components/Preloader.jsx'
import TopBar from './components/TopBar.jsx'
import Header from './components/Header.jsx'
import Hero from './components/Hero.jsx'
import Accommodations from './components/Accommodations.jsx'
import OfferModal from './components/OfferModal.jsx'
import BackToTop from './components/BackToTop.jsx'
import WhatsAppFloat from './components/WhatsAppFloat.jsx'
import AvailabilityCalendar from './components/AvailabilityCalendar.jsx'
import BookingRequest from './components/BookingRequest.jsx'
import Services from './components/Services.jsx'
import Explore from './components/Explore.jsx'
import FacilityTeaser from './components/FacilityTeaser.jsx'
import Contact from './components/Contact.jsx'
import Location from './components/Location.jsx'
import Footer from './components/Footer.jsx'
import CabinPage from './components/CabinPage.jsx'
import FacilityPage from './components/FacilityPage.jsx'
import SeasonalAtmosphere from './components/SeasonalAtmosphere.jsx'
import HolidayBanner from './components/HolidayBanner.jsx'
import { galleryForSlug } from './data/cabins.js'
import { facilityForSlug } from './data/facilities.js'
import { resolveTheme } from './theme/resolveTheme.js'
import { resolveHoliday } from './theme/holidays.js'
import {
  getInitialLang,
  loadAllServerTranslations,
  loadServerTranslations,
  persistLang,
  translations,
} from './i18n.js'
import { appBasePath, applySeo, pathHref } from './seo.js'

const fallbackStays = (t) => [
  { id: 1, slug: 'casa-din-piatra', name: t.stay1Title, prices: [] },
  { id: 2, slug: 'casuta-din-poiana', name: t.stay2Title, prices: [] },
  { id: 3, slug: 'casuta-de-hobbit', name: t.stay3Title, prices: [] },
]

function stripBasePath(pathname) {
  const base = appBasePath()
  let path = pathname || '/'
  if (base && path.startsWith(base)) {
    path = path.slice(base.length) || '/'
  }
  return path.replace(/\/+$/, '') || '/'
}

function parseRouteFromPath(pathname = window.location.pathname, hash = window.location.hash) {
  const hashRaw = (hash || '').replace(/^#/, '').replace(/^\/+/, '')
  // Legacy hash deep-links → treated as routes (then migrated to paths)
  if (hashRaw.startsWith('stay/') || hashRaw.startsWith('facility/')) {
    const stayMatch = hashRaw.match(/^stay\/([\w-]+)/)
    if (stayMatch && galleryForSlug(stayMatch[1])) {
      return { view: 'cabin', slug: stayMatch[1], section: null, legacyHash: true }
    }
    const facilityMatch = hashRaw.match(/^facility\/([\w-]+)/)
    if (facilityMatch && facilityForSlug(facilityMatch[1])) {
      return { view: 'facility', slug: facilityMatch[1], section: null, legacyHash: true }
    }
  }

  const path = stripBasePath(pathname).replace(/^\//, '')
  const stayMatch = path.match(/^stay\/([\w-]+)/)
  if (stayMatch && galleryForSlug(stayMatch[1])) {
    return { view: 'cabin', slug: stayMatch[1], section: null }
  }
  const facilityMatch = path.match(/^facility\/([\w-]+)/)
  if (facilityMatch && facilityForSlug(facilityMatch[1])) {
    return { view: 'facility', slug: facilityMatch[1], section: null }
  }

  const sectionHash = hashRaw && !hashRaw.startsWith('stay/') && !hashRaw.startsWith('facility/')
    ? hashRaw.split(/[/?]/)[0]
    : null
  return { view: 'home', slug: null, section: sectionHash || null }
}

function navigatePath(path, { replace = false } = {}) {
  const href = pathHref(path)
  const search = window.location.search || ''
  const next = `${href}${search}`
  if (replace) {
    window.history.replaceState(null, '', next)
  } else {
    window.history.pushState(null, '', next)
  }
}

export default function App() {
  const [lang, setLang] = useState(getInitialLang)
  const [ready, setReady] = useState(false)
  const [contentKey, setContentKey] = useState(0)
  const [stays, setStays] = useState(() => fallbackStays(translations[getInitialLang()]))
  const [selectedStayId, setSelectedStayId] = useState(null)
  const [bookingDates, setBookingDates] = useState({ checkIn: '', checkOut: '' })
  const [seasonTheme, setSeasonTheme] = useState(() => resolveTheme())
  const [holiday, setHoliday] = useState(() => resolveHoliday())
  const [route, setRoute] = useState(() => parseRouteFromPath())
  const [offerModal, setOfferModal] = useState(null)
  const t = translations[lang]

  useEffect(() => {
    const syncSeason = () => {
      setSeasonTheme(resolveTheme())
      setHoliday(resolveHoliday())
    }
    syncSeason()
    window.addEventListener('popstate', syncSeason)
    return () => window.removeEventListener('popstate', syncSeason)
  }, [])

  useEffect(() => {
    document.documentElement.lang = lang
    applySeo(route, lang === 'en' ? 'en' : 'ro')
    persistLang(lang)
  }, [lang, t, route])

  useEffect(() => {
    const id = window.setTimeout(() => setReady(true), 200)
    return () => window.clearTimeout(id)
  }, [])

  // Prefer on-server locale files (admin → Traduceri can regenerate without redeploying the JS bundle)
  useEffect(() => {
    let cancelled = false
    loadAllServerTranslations().then(() => {
      if (!cancelled) setContentKey((n) => n + 1)
    })
    return () => {
      cancelled = true
    }
  }, [])

  useEffect(() => {
    let cancelled = false
    loadServerTranslations(lang).then((ok) => {
      if (!cancelled && ok) setContentKey((n) => n + 1)
    })
    return () => {
      cancelled = true
    }
  }, [lang])

  useEffect(() => {
    // Migrate legacy #stay/… and #facility/… to crawlable paths
    if (!route.legacyHash) return
    if (route.view === 'cabin') {
      navigatePath(`/stay/${route.slug}`, { replace: true })
      setRoute(parseRouteFromPath())
    } else if (route.view === 'facility') {
      navigatePath(`/facility/${route.slug}`, { replace: true })
      setRoute(parseRouteFromPath())
    }
  }, [route])

  useEffect(() => {
    const onNav = () => setRoute(parseRouteFromPath())
    window.addEventListener('popstate', onNav)
    window.addEventListener('hashchange', onNav)
    return () => {
      window.removeEventListener('popstate', onNav)
      window.removeEventListener('hashchange', onNav)
    }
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
          setSelectedStayId((prev) => (prev != null ? prev : data.items[0].id))
        } else {
          const fb = fallbackStays(translations[lang])
          setStays(fb)
          setSelectedStayId((prev) => (prev != null ? prev : fb[0].id))
        }
      })
      .catch(() => {
        const fb = fallbackStays(translations[lang])
        setStays(fb)
        setSelectedStayId((prev) => (prev != null ? prev : fb[0].id))
      })
  }, [lang])

  function changeLang(next) {
    if (next === lang) return
    setLang(next)
    setContentKey((k) => k + 1)
  }

  function goHome(section) {
    const base = pathHref('/')
    const search = window.location.search || ''
    const hash = section ? `#${section}` : ''
    const next = `${base}${search}${hash}`
    const onHome =
      stripBasePath(window.location.pathname) === '/' ||
      stripBasePath(window.location.pathname) === ''
    if (onHome && section) {
      window.history.replaceState(null, '', next)
      setRoute(parseRouteFromPath())
      document.getElementById(section)?.scrollIntoView({ behavior: 'smooth' })
      return
    }
    if (onHome && !section) {
      window.history.replaceState(null, '', `${base}${search}`)
      setRoute({ view: 'home', slug: null, section: null })
      window.scrollTo({ top: 0, behavior: 'smooth' })
      return
    }
    window.history.pushState(null, '', next)
    setRoute(parseRouteFromPath())
    if (!section) {
      window.scrollTo({ top: 0, behavior: 'smooth' })
    }
  }

  function openCabin(slug) {
    navigatePath(`/stay/${slug}`)
    setRoute({ view: 'cabin', slug, section: null })
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  function openFacility(slug) {
    navigatePath(`/facility/${slug}`)
    setRoute({ view: 'facility', slug, section: null })
    window.scrollTo({ top: 0, behavior: 'smooth' })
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
          name: cabinGallery?.copy?.resolved
            ? cabinGallery.copy.title
            : cabinGallery
              ? t[cabinGallery.copy.title]
              : route.slug,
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
      <HolidayBanner t={t} holiday={holiday} />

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
            <Accommodations
              t={t}
              lang={lang}
              stays={stays}
              onBookStay={setSelectedStayId}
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
            <Explore t={t} />
            <Contact lang={lang} t={t} />
            <Location lang={lang} t={t} />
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
      <WhatsAppFloat t={t} />
      <BackToTop
        t={t}
        onGoTop={() => {
          if (route.view !== 'home') {
            goHome()
            return
          }
          window.scrollTo({ top: 0, behavior: 'smooth' })
          if (window.location.hash) {
            window.history.replaceState(
              null,
              '',
              `${window.location.pathname}${window.location.search}`,
            )
          }
        }}
      />
    </div>
  )
}
