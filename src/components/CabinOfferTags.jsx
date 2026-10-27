import { useInView } from '../hooks/useInView.js'
import { formatOfferPrice, offersForStay } from '../lib/offers.js'

/** Bottom-of-page strip: each cabin with clickable offer tags. */
export default function CabinOfferTags({ t, lang, stays, onOpenOffer }) {
  const [ref, visible] = useInView({ threshold: 0.1 })

  const rows = (stays || [])
    .map((stay) => ({ stay, offers: offersForStay(stay) }))
    .filter((row) => row.offers.length > 0)

  if (!rows.length) return null

  return (
    <section
      id="cabin-offers"
      ref={ref}
      className={`section cabin-offer-tags${visible ? ' is-visible' : ''}`}
      aria-labelledby="cabin-offers-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.cabinOffersEyebrow}</p>
        <h2 id="cabin-offers-title">{t.cabinOffersTitle}</h2>
        <p className="section-lead">{t.cabinOffersLead}</p>
      </div>

      <div className="cabin-offer-tags__list">
        {rows.map(({ stay, offers }, index) => (
          <div
            key={stay.id || stay.slug}
            className="cabin-offer-tags__row"
            style={{ '--delay': `${index * 70}ms` }}
          >
            <h3 className="cabin-offer-tags__cabin">{stay.name}</h3>
            <div className="cabin-offer-tags__chips">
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
          </div>
        ))}
      </div>
    </section>
  )
}
