import { useCallback, useEffect, useMemo, useState } from 'react'
import { createPortal } from 'react-dom'
import { useInView } from '../hooks/useInView.js'
import { useLightboxSwipe } from '../hooks/useLightboxSwipe.js'
import { facilityForSlug } from '../data/facilities.js'

export default function FacilityPage({ slug, t, onBack, onBook }) {
  const gallery = facilityForSlug(slug)
  const categories = gallery?.categories || []
  const copy = gallery?.copy
  const [activeCat, setActiveCat] = useState('all')
  const [lightbox, setLightbox] = useState(null)
  const [introRef, introVisible] = useInView({ threshold: 0.12 })
  const [galRef, galVisible] = useInView({ threshold: 0.08 })

  const catLabels = {
    all: t.galleryAll,
    jacuzzi: t.galleryJacuzzi,
    salt: t.gallerySalt,
    lounge: t.galleryLounge,
    tours: t.galleryTours,
    trails: t.galleryTrails,
    dishes: t.galleryDishes,
    table: t.galleryTable,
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
    setActiveCat('all')
    setLightbox(null)
  }, [slug])

  useEffect(() => {
    setLightbox(null)
  }, [activeCat])

  const goNextPhoto = useCallback(() => {
    setLightbox((i) =>
      i == null || !flatPhotos.length ? i : (i + 1) % flatPhotos.length,
    )
  }, [flatPhotos.length])

  const goPrevPhoto = useCallback(() => {
    setLightbox((i) =>
      i == null || !flatPhotos.length
        ? i
        : (i - 1 + flatPhotos.length) % flatPhotos.length,
    )
  }, [flatPhotos.length])

  const swipeHandlers = useLightboxSwipe({
    enabled: lightbox != null && flatPhotos.length > 1,
    onNext: goNextPhoto,
    onPrev: goPrevPhoto,
  })

  useEffect(() => {
    if (lightbox == null) return undefined
    const onKey = (e) => {
      if (e.key === 'Escape') setLightbox(null)
      if (e.key === 'ArrowRight') goNextPhoto()
      if (e.key === 'ArrowLeft') goPrevPhoto()
    }
    document.body.style.overflow = 'hidden'
    document.body.classList.add('lightbox-open')
    window.addEventListener('keydown', onKey)
    return () => {
      document.body.style.overflow = ''
      document.body.classList.remove('lightbox-open')
      window.removeEventListener('keydown', onKey)
    }
  }, [lightbox, goNextPhoto, goPrevPhoto])

  if (!gallery || !copy) {
    return (
      <div className="cabin-missing">
        <p>{t.facilityMissing}</p>
        <button type="button" className="btn btn-primary" onClick={onBack}>
          {t.facilityBack}
        </button>
      </div>
    )
  }

  const title = t[copy.title]
  const lead = t[copy.lead]
  const body = t[copy.body]
  const features = t[copy.features]

  return (
    <article className="cabin-page">
      <section
        className="cabin-hero"
        style={{ '--cabin-hero': `url(${gallery.hero})` }}
        aria-label={title}
      >
        <div className="cabin-hero__veil" />
        <div className="cabin-hero__content">
          <button type="button" className="cabin-back" onClick={onBack}>
            ← {t.facilityBack}
          </button>
          <p className="eyebrow cabin-hero__eyebrow">{t.facilityEyebrow}</p>
          <h1 className="cabin-hero__title">{title}</h1>
          <p className="cabin-hero__lead">{lead}</p>
          <div className="cabin-hero__actions">
            <a
              className="btn btn-primary"
              href="#booking"
              onClick={(e) => {
                e.preventDefault()
                onBook?.()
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
            <p className="eyebrow">{t[copy.aboutEyebrow]}</p>
            <h2>{t[copy.aboutTitle]}</h2>
            <p className="section-lead">{body}</p>
            {copy.sharedNote && (
              <p className="cabin-price cabin-price--muted">{t[copy.sharedNote]}</p>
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
          <p className="section-lead">{t[copy.galleryLead]}</p>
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
          {flatPhotos.map((photoItem, index) => (
            <button
              key={`${photoItem.src}-${index}`}
              type="button"
              className="gallery-item"
              style={{ '--delay': `${(index % 8) * 40}ms` }}
              onClick={() => setLightbox(index)}
              aria-label={t[photoItem.altKey] || t.cabinOpenPhoto}
            >
              <img
                src={photoItem.src}
                alt={t[photoItem.altKey] || ''}
                loading="lazy"
                decoding="async"
              />
              <span className="gallery-item__cat">{catLabels[photoItem.category]}</span>
            </button>
          ))}
        </div>
      </section>

      <section className="section cabin-cta">
        <div className="cabin-cta__inner">
          <h2>{t[copy.ctaTitle]}</h2>
          <p>{t[copy.ctaLead]}</p>
          <div className="cabin-cta__actions">
            <a
              className="btn btn-primary"
              href="#booking"
              onClick={(e) => {
                e.preventDefault()
                onBook?.()
              }}
            >
              {t.bookCta}
            </a>
            <button type="button" className="btn btn-ghost" onClick={onBack}>
              {t.facilityBack}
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
            {...swipeHandlers}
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
                goPrevPhoto()
              }}
            >
              ‹
            </button>
            <figure className="lightbox__figure" onClick={(e) => e.stopPropagation()}>
              <img
                src={flatPhotos[lightbox].src}
                alt={t[flatPhotos[lightbox].altKey] || ''}
                draggable={false}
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
                goNextPhoto()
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
