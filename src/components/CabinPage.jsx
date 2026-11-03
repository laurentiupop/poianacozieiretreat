import { useCallback, useEffect, useMemo, useState } from 'react'
import { createPortal } from 'react-dom'
import { useInView } from '../hooks/useInView.js'
import { useLightboxSwipe } from '../hooks/useLightboxSwipe.js'
import { galleryForSlug } from '../data/cabins.js'
import { formatOfferPrice, offersForStay } from '../lib/offers.js'

function withBaseUrl(src) {
  if (!src || typeof src !== 'string') return src
  const base = (import.meta.env.BASE_URL || '/').replace(/\/$/, '')
  // API under /test used to emit /media/... without the /test prefix
  if (base && src.startsWith('/media/')) return `${base}${src}`
  return src
}

function stemName(filename) {
  return String(filename || '')
    .split('/')
    .pop()
    .replace(/\.[^.]+$/, '')
}

function isPlaceholderAlt(alt, filename) {
  if (!alt) return true
  const stem = stemName(filename)
  const base = String(filename || '').split('/').pop()
  return alt === stem || alt === base || alt === filename
}

function mapRemotePhotos(photos) {
  return (photos || []).map((photo) => ({
    src: withBaseUrl(photo.src),
    altKey: null,
    // Ignore DB placeholders that are just the filename
    altText: isPlaceholderAlt(photo.alt, photo.filename || photo.src)
      ? ''
      : photo.alt || '',
  }))
}

function photoLabel(photo, t) {
  if (photo.altKey && t[photo.altKey]) return t[photo.altKey]
  if (photo.altText) return photo.altText
  return t.cabinOpenPhoto
}

function galleryFromRemote(remote) {
  if (!remote?.ok) return null
  const categories = (remote.categories || []).map((cat) => ({
    id: cat.id,
    photos: mapRemotePhotos(cat.photos),
  }))
  if (!remote.copy && !categories.length) return null
  return {
    slug: remote.slug,
    hero: withBaseUrl(remote.hero) || '',
    cover: withBaseUrl(remote.cover) || '',
    copy: remote.copy || null,
    categories,
  }
}

function mergeGallery(base, remote) {
  if (!base) return galleryFromRemote(remote)
  if (!remote?.categories?.length) {
    // Keep static base; still adopt DB copy extras if present for hero/cover
    if (!remote) return base
    return {
      ...base,
      hero: base.hero || withBaseUrl(remote.hero),
      cover: base.cover || withBaseUrl(remote.cover),
    }
  }

  // Keep curated static gallery; overlay matching DB files and append new ones.
  // Sync must never blank the public gallery.
  const byFile = new Map()
  for (const cat of remote.categories) {
    for (const photo of mapRemotePhotos(cat.photos)) {
      const name = (photo.src || '').split('/').pop()
      if (!name) continue
      byFile.set(name, { ...photo, category: cat.id })
    }
  }

  const categories = (base.categories || []).map((cat) => ({
    ...cat,
    photos: cat.photos.map((photo) => {
      const name = (photo.src || '').split('/').pop()
      const remotePhoto = name ? byFile.get(name) : null
      if (!remotePhoto) return photo
      byFile.delete(name)
      return {
        ...photo,
        src: remotePhoto.src || photo.src,
        // Keep curated i18n altKey; only adopt real custom DB captions
        altText: remotePhoto.altText || photo.altText || null,
        altKey: photo.altKey,
      }
    }),
  }))

  const leftovers = [...byFile.values()]
  if (leftovers.length) {
    const grouped = new Map()
    for (const photo of leftovers) {
      const id = photo.category || 'extra'
      if (!grouped.has(id)) grouped.set(id, [])
      grouped.get(id).push({
        src: photo.src,
        altKey: null,
        altText: photo.altText || '',
      })
    }
    for (const [id, photos] of grouped) {
      const existing = categories.find((c) => c.id === id)
      if (existing) existing.photos.push(...photos)
      else categories.push({ id, photos })
    }
  }

  return {
    ...base,
    hero: base.hero || withBaseUrl(remote.hero),
    cover: base.cover || withBaseUrl(remote.cover),
    categories,
  }
}

function resolveCabinCopy(copy, t, stay) {
  if (!copy) return null
  if (copy.resolved) {
    return {
      title: copy.title || stay?.name || '',
      lead: copy.lead || '',
      body: copy.body || '',
      features: Array.isArray(copy.features) ? copy.features : [],
      aboutEyebrow: copy.aboutEyebrow || t.stayEyebrow,
      aboutTitle: copy.aboutTitle || copy.title || stay?.name || '',
      galleryLead: copy.galleryLead || '',
      ctaTitle: copy.ctaTitle || t.bookCta,
      ctaLead: copy.ctaLead || '',
    }
  }
  return {
    title: t[copy.title] || stay?.name || '',
    lead: t[copy.lead] || '',
    body: t[copy.body] || '',
    features: t[copy.features] || [],
    aboutEyebrow: t[copy.aboutEyebrow] || t.stayEyebrow,
    aboutTitle: t[copy.aboutTitle] || '',
    galleryLead: t[copy.galleryLead] || '',
    ctaTitle: t[copy.ctaTitle] || t.bookCta,
    ctaLead: t[copy.ctaLead] || '',
  }
}

export default function CabinPage({
  slug,
  stay,
  t,
  lang,
  onBack,
  onBook,
  onOpenOffer,
}) {
  const [gallery, setGallery] = useState(() => galleryForSlug(slug))
  const categories = gallery?.categories || []
  const copy = gallery?.copy
  const [activeCat, setActiveCat] = useState('all')
  const [lightbox, setLightbox] = useState(null)
  const [introRef, introVisible] = useInView({ threshold: 0.12 })
  const [galRef, galVisible] = useInView({ threshold: 0.01 })

  useEffect(() => {
    const base = galleryForSlug(slug)
    setGallery(base)
    if (!slug) return undefined
    const controller = new AbortController()
    const url =
      `${import.meta.env.BASE_URL}api/gallery.php?slug=${encodeURIComponent(slug)}&lang=${lang}`.replace(
        /\/{2,}/g,
        '/',
      )
    fetch(url, { signal: controller.signal })
      .then((r) => r.json())
      .then((data) => {
        if (!data?.ok) return
        if (data.source === 'db' || data.source === 'db-empty' || data.copy) {
          setGallery(mergeGallery(base, data))
        }
      })
      .catch(() => {})
    return () => controller.abort()
  }, [slug, lang])

  const catLabels = {
    all: t.galleryAll,
    exterior: t.galleryExterior,
    terrace: t.galleryTerrace,
    interior: t.galleryInterior,
    kitchen: t.galleryKitchen,
    bathroom: t.galleryBathroom,
    bedroom: t.galleryBedroom,
    views: t.galleryViews,
    extra: t.galleryExtra,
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

  const text = resolveCabinCopy(copy, t, stay)

  if (!gallery || !text) {
    return (
      <div className="cabin-missing">
        <p>{t.cabinMissing}</p>
        <button type="button" className="btn btn-primary" onClick={onBack}>
          {t.cabinBack}
        </button>
      </div>
    )
  }

  const { title, lead, body, features } = text
  const topPrice = stay?.prices?.[0]
  const cabinOffers = offersForStay(stay)

  return (
    <article className="cabin-page">
      <section
        className="cabin-hero"
        style={
          gallery.hero
            ? { '--cabin-hero': `url(${gallery.hero})` }
            : { background: 'linear-gradient(160deg, #0e1f17, #1a3326)' }
        }
        aria-label={title}
      >
        <div className="cabin-hero__veil" />
        <div className="cabin-hero__content">
          <button type="button" className="cabin-back" onClick={onBack}>
            ← {t.cabinBack}
          </button>
          <p className="eyebrow cabin-hero__eyebrow">{t.stayEyebrow}</p>
          <h1 className="cabin-hero__title">{title}</h1>
          <p className="cabin-hero__lead">{lead}</p>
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
            <p className="eyebrow">{text.aboutEyebrow}</p>
            <h2>{text.aboutTitle}</h2>
            <p className="section-lead">{body}</p>
            {topPrice ? (
              <p className={`cabin-price${topPrice.is_offer ? ' cabin-price--offer' : ''}`}>
                {topPrice.is_offer && (
                  <span className="stay-offer-badge">{t.offerBadge}</span>
                )}
                <strong>
                  {formatOfferPrice(topPrice.price_per_night, topPrice.currency, lang)}
                </strong>
                {topPrice.compare_at_price != null &&
                  topPrice.compare_at_price > topPrice.price_per_night && (
                    <span className="stay-price-was">
                      {formatOfferPrice(
                        topPrice.compare_at_price,
                        topPrice.currency,
                        lang,
                      )}
                    </span>
                  )}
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
            <p className="stay-price-note">{t.staySpecialEventsNote}</p>
            {cabinOffers.length > 0 && (
              <div className="stay-offer-chips cabin-offer-chips" aria-label={t.offersTitle}>
                {cabinOffers.map((offer) => (
                  <button
                    key={offer.id}
                    type="button"
                    className="offer-chip"
                    onClick={() => onOpenOffer?.(stay, offer)}
                  >
                    <span className="offer-chip__badge">{t.offerBadge}</span>
                    <span className="offer-chip__label">{offer.label}</span>
                    <span className="offer-chip__price">
                      {formatOfferPrice(offer.price_per_night, offer.currency, lang)}
                    </span>
                  </button>
                ))}
              </div>
            )}
          </div>
          {features.length > 0 && (
            <ul className="cabin-features">
              {features.map((item) => (
                <li key={item}>{item}</li>
              ))}
            </ul>
          )}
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
          <p className="section-lead">{text.galleryLead}</p>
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
              onClick={() => setLightbox(index)}
              aria-label={photoLabel(photoItem, t)}
            >
              <img
                src={photoItem.src}
                alt={photoLabel(photoItem, t)}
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
          <h2>{text.ctaTitle}</h2>
          <p>{text.ctaLead}</p>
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
            {...swipeHandlers}
          >
            <button
              type="button"
              className="lightbox__close"
              aria-label={t.lightboxClose}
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
                alt={photoLabel(flatPhotos[lightbox], t)}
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
