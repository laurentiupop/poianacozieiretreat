import { useInView } from '../hooks/useInView.js'
import { galleryForSlug } from '../data/cabins.js'
import { formatOfferPrice, offersForStay } from '../lib/offers.js'
import { pathHref } from '../seo.js'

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

export default function Accommodations({
  t,
  lang,
  stays,
  onBookStay,
  onOpenStay,
  onOpenOffer,
}) {
  const [ref, visible] = useInView({ threshold: 0.12 })

  const cards = (stays?.length
    ? stays
    : Object.keys(CONTENT).map((slug, i) => ({
        id: i + 1,
        slug,
        name: t[CONTENT[slug].title],
        prices: [],
        offers: [],
      }))
  ).map((stay, index) => {
    const meta = CONTENT[stay.slug] || null
    const gallery = galleryForSlug(stay.slug)
    const offers = offersForStay(stay)
    const features = Array.isArray(stay.features)
      ? stay.features
      : meta
        ? t[meta.features] || []
        : []
    return {
      ...stay,
      meta,
      indexKey: meta?.key || String(index + 1),
      displayLead: stay.lead || (meta ? t[meta.lead] : ''),
      displayBody: stay.body || (meta ? t[meta.body] : ''),
      displayFeatures: features,
      cover: stay.cover || gallery?.cover || null,
      offers,
    }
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
          const offers = stay.offers || []
          return (
            <article
              key={stay.id || stay.slug}
              className={`stay-card${hasGallery ? ' stay-card--photo' : ''}`}
              style={{ '--delay': `${index * 90}ms` }}
            >
              {hasGallery && (
                <a
                  className="stay-cover"
                  href={pathHref(`/stay/${stay.slug}`)}
                  onClick={(e) => {
                    e.preventDefault()
                    onOpenStay?.(stay.slug)
                  }}
                >
                  <img src={stay.cover} alt={stay.name || t[stay.meta.title]} loading="lazy" decoding="async" />
                  {offers.length > 0 && (
                    <span className="stay-cover-offer">{t.offerBadge}</span>
                  )}
                </a>
              )}
              <div className="stay-card__body">
                <p className="stay-index">0{stay.indexKey}</p>
                <h3>
                  {stay.name || (stay.meta ? t[stay.meta.title] : stay.slug)}
                  {offers.length > 0 && !hasGallery && (
                    <span className="stay-offer-badge stay-offer-badge--inline">
                      {t.offerBadge}
                    </span>
                  )}
                </h3>
                {stay.displayLead ? <p className="stay-lead">{stay.displayLead}</p> : null}
                {topPrice ? (
                  <p className={`stay-price${topPrice.is_offer ? ' stay-price--offer' : ''}`}>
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
                  <p className="stay-price stay-price--muted">{t.priceOnRequest}</p>
                )}
                <p className="stay-price-note">{t.staySpecialEventsNote}</p>

                {offers.length > 0 && (
                  <div className="stay-offer-chips" aria-label={t.offersTitle}>
                    {offers.map((offer) => (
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

                {stay.displayBody ? <p className="stay-body">{stay.displayBody}</p> : null}
                {stay.displayFeatures.length > 0 && (
                  <ul className="stay-features">
                    {stay.displayFeatures.map((item) => (
                      <li key={item}>{item}</li>
                    ))}
                  </ul>
                )}
                {stay.prices?.length > 1 && (
                  <ul className="stay-price-list">
                    {stay.prices.map((p) => (
                      <li key={p.id}>
                        {p.is_offer ? (
                          <button
                            type="button"
                            className="stay-price-list__offer"
                            onClick={() => onOpenOffer?.(stay, p)}
                          >
                            {p.label}:{' '}
                            {formatOfferPrice(p.price_per_night, p.currency, lang)}
                          </button>
                        ) : (
                          <>
                            {p.label}:{' '}
                            {formatOfferPrice(p.price_per_night, p.currency, lang)}
                          </>
                        )}
                      </li>
                    ))}
                  </ul>
                )}
                <div className="stay-actions">
                  {hasGallery && (
                    <a
                      className="btn btn-ghost stay-book"
                      href={pathHref(`/stay/${stay.slug}`)}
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
