import { useEffect, useMemo, useState } from 'react'
import { createPortal } from 'react-dom'
import { useInView } from '../hooks/useInView.js'
import { galleryForSlug } from '../data/casaDinPiatra.js'

function formatPrice(price, currency, lang) {
  try {
    return new Intl.NumberFormat(lang === 'en' ? 'en-GB' : 'ro-RO', {
      style: 'currency',
      currency: currency || 'RON',
      maximumFractionDigits: 0,
    }).format(price)
  } catch {
    return `${price} ${currency || 'RON'}`
  }
}

export default function CabinPage({
  slug,
  stay,
  t,
  lang,
  onBack,
  onBook,
}) {
  const gallery = galleryForSlug(slug)
  const categories = gallery?.categories || []
  const [activeCat, setActiveCat] = useState('all')
  const [lightbox, setLightbox] = useState(null)
  const [introRef, introVisible] = useInView({ threshold: 0.12 })
  const [galRef, galVisible] = useInView({ threshold: 0.08 })

  const catLabels = {
    all: t.galleryAll,
    exterior: t.galleryExterior,
    terrace: t.galleryTerrace,
    interior: t.galleryInterior,
    kitchen: t.galleryKitchen,
    bedroom: t.galleryBedroom,
    views: t.galleryViews,
  }

  const flatPhotos = useMemo(() => {
    const list = []
    for (const cat of categories) {
      if (activeCat !== 'all' && cat.id !== activeCat) continue
      for (const photo of cat.photos) {
        list.push({ ...photo, category: cat.id })
      }
    }
    return list
  }, [categories, activeCat])

  useEffect(() => {
    window.scrollTo(0, 0)
  }, [slug])

  useEffect(() => {
    setLightbox(null)
  }, [activeCat])

  useEffect(() => {
    if (lightbox == null) return undefined
    const total = flatPhotos.length
    const onKey = (e) => {
      if (e.key === 'Escape') setLightbox(null)
      if (e.key === 'ArrowRight' && total) {
        setLightbox((i) => (i == null ? i : (i + 1) % total))
      }
      if (e.key === 'ArrowLeft' && total) {
        setLightbox((i) => (i == null ? i : (i - 1 + total) % total))
      }
    }
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', onKey)
    return () => {
      document.body.style.overflow = ''
      window.removeEventListener('keydown', onKey)
    }
  }, [lightbox, flatPhotos.length])

  if (!gallery) {
    return (
      <div className="cabin-missing">
        <p>{t.cabinMissing}</p>
        <button type="button" className="btn btn-primary" onClick={onBack}>
          {t.cabinBack}
        </button>
      </div>
    )
  }

  const topPrice = stay?.prices?.[0]
  const features = t.stay1Features

  return (
    <article className="cabin-page">
      <section
        className="cabin-hero"
        style={{ '--cabin-hero': `url(${gallery.hero})` }}
        aria-label={t.stay1Title}
      >
        <div className="cabin-hero__veil" />
        <div className="cabin-hero__content">
          <button type="button" className="cabin-back" onClick={onBack}>
            ← {t.cabinBack}
          </button>
          <p className="eyebrow cabin-hero__eyebrow">{t.stayEyebrow}</p>
          <h1 className="cabin-hero__title">{t.stay1Title}</h1>
          <p className="cabin-hero__lead">{t.stay1Lead}</p>
          <div className="cabin-hero__actions">
            <a
              className="btn btn-primary"
              href="#booking"
              onClick={(e) => {
                e.preventDefault()
                onBook?.(stay?.id)
              }}
            >
              {t.bookCta}
            </a>
            <a className="btn btn-ghost cabin-hero__ghost" href="#cabin-gallery">
              {t.cabinGalleryCta}
            </a>
          </div>
        </div>
      </section>

      <section
        ref={introRef}
        className={`section cabin-intro${introVisible ? ' is-visible' : ''}`}
      >
        <div className="cabin-intro__grid">
          <div>
            <p className="eyebrow">{t.cabinAboutEyebrow}</p>
            <h2>{t.cabinAboutTitle}</h2>
            <p className="section-lead">{t.stay1Body}</p>
            {topPrice ? (
              <p className="cabin-price">
                <strong>
                  {formatPrice(topPrice.price_per_night, topPrice.currency, lang)}
                </strong>
                <span>
                  {' '}
                  / {t.priceNight}
                  {topPrice.min_nights > 1
                    ? ` · ${t.priceMinNights.replace('{n}', String(topPrice.min_nights))}`
                    : ''}
                </span>
              </p>
            ) : (
              <p className="cabin-price cabin-price--muted">{t.priceOnRequest}</p>
            )}
          </div>
          <ul className="cabin-features">
            {features.map((item) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </div>
      </section>

      <section
        id="cabin-gallery"
        ref={galRef}
        className={`section cabin-gallery${galVisible ? ' is-visible' : ''}`}
        aria-labelledby="cabin-gallery-title"
      >
        <div className="section-heading">
          <p className="eyebrow">{t.cabinGalleryEyebrow}</p>
          <h2 id="cabin-gallery-title">{t.cabinGalleryTitle}</h2>
          <p className="section-lead">{t.cabinGalleryLead}</p>
        </div>

        <div className="gallery-filters" role="tablist" aria-label={t.cabinGalleryTitle}>
          {['all', ...categories.map((c) => c.id)].map((id) => (
            <button
              key={id}
              type="button"
              role="tab"
              aria-selected={activeCat === id}
              className={`gallery-filter${activeCat === id ? ' is-active' : ''}`}
              onClick={() => setActiveCat(id)}
            >
              {catLabels[id] || id}
            </button>
          ))}
        </div>

        <div className="gallery-grid">
          {flatPhotos.map((photo, index) => (
            <button
              key={`${photo.src}-${index}`}
              type="button"
              className="gallery-item"
              style={{ '--delay': `${(index % 8) * 40}ms` }}
              onClick={() => setLightbox(index)}
              aria-label={t[photo.altKey] || t.cabinOpenPhoto}
            >
              <img
                src={photo.src}
                alt={t[photo.altKey] || ''}
                loading="lazy"
                decoding="async"
              />
              <span className="gallery-item__cat">{catLabels[photo.category]}</span>
            </button>
          ))}
        </div>
      </section>

      <section className="section cabin-cta">
        <div className="cabin-cta__inner">
          <h2>{t.cabinCtaTitle}</h2>
          <p>{t.cabinCtaLead}</p>
          <div className="cabin-cta__actions">
            <a
              className="btn btn-primary"
              href="#booking"
              onClick={(e) => {
                e.preventDefault()
                onBook?.(stay?.id)
              }}
            >
              {t.bookCta}
            </a>
            <button type="button" className="btn btn-ghost" onClick={onBack}>
              {t.cabinBack}
            </button>
          </div>
        </div>
      </section>

      {lightbox != null &&
        flatPhotos[lightbox] &&
        createPortal(
          <div
            className="lightbox"
            role="dialog"
            aria-modal="true"
            aria-label={t.cabinOpenPhoto}
            onClick={() => setLightbox(null)}
          >
            <button
              type="button"
              className="lightbox__close"
              aria-label={t.menuClose}
              onClick={() => setLightbox(null)}
            >
              ×
            </button>
            <button
              type="button"
              className="lightbox__nav lightbox__nav--prev"
              aria-label="Previous"
              onClick={(e) => {
                e.stopPropagation()
                setLightbox((i) => (i - 1 + flatPhotos.length) % flatPhotos.length)
              }}
            >
              ‹
            </button>
            <figure className="lightbox__figure" onClick={(e) => e.stopPropagation()}>
              <img
                src={flatPhotos[lightbox].src}
                alt={t[flatPhotos[lightbox].altKey] || ''}
              />
              <figcaption>
                {catLabels[flatPhotos[lightbox].category]}
                {' · '}
                {lightbox + 1}/{flatPhotos.length}
              </figcaption>
            </figure>
            <button
              type="button"
              className="lightbox__nav lightbox__nav--next"
              aria-label="Next"
              onClick={(e) => {
                e.stopPropagation()
                setLightbox((i) => (i + 1) % flatPhotos.length)
              }}
            >
              ›
            </button>
          </div>,
          document.body,
        )}
    </article>
  )
}
