import { useInView } from '../hooks/useInView.js'
import { galleryForSlug } from '../data/cabins.js'
import { formatOfferDate, formatOfferPrice, offersForStay } from '../lib/offers.js'

export default function Offers({ t, lang, stays, onBookStay, onOpenStay, onOpenOffer }) {
  const [ref, visible] = useInView({ threshold: 0.12 })

  const items = (stays || []).flatMap((stay) => {
    const offers = offersForStay(stay)
    return offers.map((offer) => ({
      stay,
      offer,
      cover: galleryForSlug(stay.slug)?.cover || null,
    }))
  })

  if (!items.length) return null

  return (
    <section
      id="offers"
      ref={ref}
      className={`section offers${visible ? ' is-visible' : ''}`}
      aria-labelledby="offers-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.offersEyebrow}</p>
        <h2 id="offers-title">{t.offersTitle}</h2>
        <p className="section-lead">{t.offersLead}</p>
      </div>

      <div className="offers-grid">
        {items.map(({ stay, offer, cover }, index) => {
          const until = formatOfferDate(offer.valid_to, lang)
          return (
            <article
              key={`${stay.slug}-${offer.id}`}
              className={`offer-card${cover ? ' offer-card--photo' : ''}`}
              style={{ '--delay': `${index * 80}ms` }}
            >
              {cover && (
                <button
                  type="button"
                  className="offer-cover"
                  onClick={() => onOpenOffer?.(stay, offer)}
                >
                  <img src={cover} alt="" loading="lazy" decoding="async" />
                  <span className="offer-cover-badge">{t.offerBadge}</span>
                </button>
              )}
              <div className="offer-card__body">
                {!cover && <span className="stay-offer-badge">{t.offerBadge}</span>}
                <h3>{stay.name}</h3>
                <button
                  type="button"
                  className="offer-label offer-label--btn"
                  onClick={() => onOpenOffer?.(stay, offer)}
                >
                  {offer.label}
                </button>
                <p className="offer-price">
                  <strong>
                    {formatOfferPrice(offer.price_per_night, offer.currency, lang)}
                  </strong>
                  {offer.compare_at_price != null &&
                    offer.compare_at_price > offer.price_per_night && (
                      <span className="stay-price-was">
                        {formatOfferPrice(offer.compare_at_price, offer.currency, lang)}
                      </span>
                    )}
                  <span>
                    {' '}
                    / {t.priceNight}
                    {offer.min_nights > 1
                      ? ` · ${t.priceMinNights.replace('{n}', String(offer.min_nights))}`
                      : ''}
                  </span>
                </p>
                {until && (
                  <p className="offer-valid">
                    {t.offersValidUntil.replace('{date}', until)}
                  </p>
                )}
                {offer.notes ? <p className="offer-notes">{offer.notes}</p> : null}
                <div className="offer-actions">
                  <button
                    type="button"
                    className="btn btn-ghost"
                    onClick={() => onOpenOffer?.(stay, offer)}
                  >
                    {t.offerDetails}
                  </button>
                  <a
                    className="btn btn-ghost"
                    href={`#stay/${stay.slug}`}
                    onClick={(e) => {
                      e.preventDefault()
                      onOpenStay?.(stay.slug)
                    }}
                  >
                    {t.offersViewStay}
                  </a>
                  <a
                    className="btn btn-primary"
                    href="#booking"
                    onClick={() => onBookStay?.(stay.id)}
                  >
                    {t.bookCta}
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
