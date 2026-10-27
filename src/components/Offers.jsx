import { useInView } from '../hooks/useInView.js'
import { galleryForSlug } from '../data/cabins.js'
import { localeForLang } from '../i18n.js'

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

function formatDate(iso, lang) {
  if (!iso) return null
  try {
    return new Intl.DateTimeFormat(localeForLang(lang), {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(new Date(`${iso}T12:00:00`))
  } catch {
    return iso
  }
}

export default function Offers({ t, lang, stays, onBookStay, onOpenStay }) {
  const [ref, visible] = useInView({ threshold: 0.12 })

  const items = (stays || []).flatMap((stay) => {
    const offers = stay.offers?.length
      ? stay.offers
      : (stay.prices || []).filter((p) => p.is_offer)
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
          const until = formatDate(offer.valid_to, lang)
          return (
            <article
              key={`${stay.slug}-${offer.id}`}
              className={`offer-card${cover ? ' offer-card--photo' : ''}`}
              style={{ '--delay': `${index * 80}ms` }}
            >
              {cover && (
                <a
                  className="offer-cover"
                  href={`#stay/${stay.slug}`}
                  onClick={(e) => {
                    e.preventDefault()
                    onOpenStay?.(stay.slug)
                  }}
                >
                  <img src={cover} alt="" loading="lazy" decoding="async" />
                  <span className="offer-cover-badge">{t.offerBadge}</span>
                </a>
              )}
              <div className="offer-card__body">
                {!cover && <span className="stay-offer-badge">{t.offerBadge}</span>}
                <h3>{stay.name}</h3>
                <p className="offer-label">{offer.label}</p>
                <p className="offer-price">
                  <strong>
                    {formatPrice(offer.price_per_night, offer.currency, lang)}
                  </strong>
                  {offer.compare_at_price != null &&
                    offer.compare_at_price > offer.price_per_night && (
                      <span className="stay-price-was">
                        {formatPrice(offer.compare_at_price, offer.currency, lang)}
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
