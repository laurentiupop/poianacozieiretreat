import { useInView } from '../hooks/useInView.js'
import { galleryForSlug } from '../data/cabins.js'
import { localeForLang } from '../i18n.js'

const CONTENT = {
  'casa-din-piatra': {
    key: '1',
    title: 'stay1Title',
    lead: 'stay1Lead',
    body: 'stay1Body',
    features: 'stay1Features',
  },
  'casuta-din-poiana': {
    key: '2',
    title: 'stay2Title',
    lead: 'stay2Lead',
    body: 'stay2Body',
    features: 'stay2Features',
  },
  'casuta-de-hobbit': {
    key: '3',
    title: 'stay3Title',
    lead: 'stay3Lead',
    body: 'stay3Body',
    features: 'stay3Features',
  },
}

function formatPrice(price, currency, lang) {
  try {
    return new Intl.NumberFormat(localeForLang(lang), {
      style: 'currency',
      currency: currency || 'RON',
      maximumFractionDigits: 0,
    }).format(price)
  } catch {
    return `${price} ${currency || 'RON'}`
  }
}

export default function Accommodations({ t, lang, stays, onBookStay, onOpenStay }) {
  const [ref, visible] = useInView({ threshold: 0.12 })

  const cards = (stays?.length
    ? stays
    : Object.keys(CONTENT).map((slug, i) => ({
        id: i + 1,
        slug,
        name: t[CONTENT[slug].title],
        prices: [],
      }))
  ).map((stay) => {
    const meta = CONTENT[stay.slug] || CONTENT['casa-din-piatra']
    const gallery = galleryForSlug(stay.slug)
    return { ...stay, meta, cover: gallery?.cover || null }
  })

  return (
    <section
      id="stays"
      ref={ref}
      className={`section stays${visible ? ' is-visible' : ''}`}
      aria-labelledby="stays-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.stayEyebrow}</p>
        <h2 id="stays-title">{t.stayTitle}</h2>
        <p className="section-lead">{t.stayLead}</p>
        <p className="stays-location">{t.stayLocation}</p>
      </div>

      <div className="stays-grid">
        {cards.map((stay, index) => {
          const topPrice = stay.prices?.[0]
          const hasGallery = Boolean(stay.cover)
          return (
            <article
              key={stay.id || stay.slug}
              className={`stay-card${hasGallery ? ' stay-card--photo' : ''}`}
              style={{ '--delay': `${index * 90}ms` }}
            >
              {hasGallery && (
                <a
                  className="stay-cover"
                  href={`#stay/${stay.slug}`}
                  onClick={(e) => {
                    e.preventDefault()
                    onOpenStay?.(stay.slug)
                  }}
                >
                  <img src={stay.cover} alt="" loading="lazy" decoding="async" />
                  {stay.has_offer && (
                    <span className="stay-cover-offer">{t.offerBadge}</span>
                  )}
                </a>
              )}
              <div className="stay-card__body">
                <p className="stay-index">0{stay.meta.key}</p>
                <h3>
                  {stay.name || t[stay.meta.title]}
                  {stay.has_offer && !hasGallery && (
                    <span className="stay-offer-badge stay-offer-badge--inline">
                      {t.offerBadge}
                    </span>
                  )}
                </h3>
                <p className="stay-lead">{t[stay.meta.lead]}</p>
                {topPrice ? (
                  <p className={`stay-price${topPrice.is_offer ? ' stay-price--offer' : ''}`}>
                    {topPrice.is_offer && <span className="stay-offer-badge">{t.offerBadge}</span>}
                    <strong>
                      {formatPrice(topPrice.price_per_night, topPrice.currency, lang)}
                    </strong>
                    {topPrice.compare_at_price != null &&
                      topPrice.compare_at_price > topPrice.price_per_night && (
                        <span className="stay-price-was">
                          {formatPrice(topPrice.compare_at_price, topPrice.currency, lang)}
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
                  <p className="stay-price stay-price--muted">{t.priceOnRequest}</p>
                )}
                {stay.has_offer && stay.offers?.length > 0 && !topPrice?.is_offer && (
                  <p className="stay-price stay-price--offer">
                    <span className="stay-offer-badge">{t.offerBadge}</span>
                    <strong>
                      {formatPrice(
                        stay.offers[0].price_per_night,
                        stay.offers[0].currency,
                        lang,
                      )}
                    </strong>
                    <span>
                      {' '}
                      / {t.priceNight}
                    </span>
                  </p>
                )}
                <p className="stay-body">{t[stay.meta.body]}</p>
                <ul className="stay-features">
                  {t[stay.meta.features].map((item) => (
                    <li key={item}>{item}</li>
                  ))}
                </ul>
                {stay.prices?.length > 1 && (
                  <ul className="stay-price-list">
                    {stay.prices.map((p) => (
                      <li key={p.id}>
                        {p.label}: {formatPrice(p.price_per_night, p.currency, lang)}
                      </li>
                    ))}
                  </ul>
                )}
                <div className="stay-actions">
                  {hasGallery && (
                    <a
                      className="btn btn-ghost stay-book"
                      href={`#stay/${stay.slug}`}
                      onClick={(e) => {
                        e.preventDefault()
                        onOpenStay?.(stay.slug)
                      }}
                    >
                      {t.stayViewPhotos}
                    </a>
                  )}
                  <a
                    className="btn btn-primary stay-book"
                    href="#booking"
                    onClick={() => onBookStay?.(stay.id)}
                  >
                    {t.bookCta}
                  </a>
                  <a
                    className="btn btn-ghost stay-book"
                    href="#availability"
                    onClick={() => onBookStay?.(stay.id)}
                  >
                    {t.calCta}
                  </a>
                </div>
              </div>
            </article>
          )
        })}
      </div>
    </section>
  )
}
