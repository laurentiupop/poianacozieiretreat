import { useEffect } from 'react'
import { createPortal } from 'react-dom'
import { galleryForSlug } from '../data/cabins.js'
import { formatOfferDate, formatOfferPrice } from '../lib/offers.js'

export default function OfferModal({
  open,
  stay,
  offer,
  t,
  lang,
  onClose,
  onBook,
  onOpenStay,
}) {
  useEffect(() => {
    if (!open) return undefined
    const onKey = (e) => {
      if (e.key === 'Escape') onClose?.()
    }
    const prev = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', onKey)
    return () => {
      document.body.style.overflow = prev
      window.removeEventListener('keydown', onKey)
    }
  }, [open, onClose])

  if (!open || !stay || !offer) return null

  const cover = galleryForSlug(stay.slug)?.cover || null
  const from = formatOfferDate(offer.valid_from, lang)
  const until = formatOfferDate(offer.valid_to, lang)
  const titleId = `offer-modal-title-${offer.id}`

  return createPortal(
    <div
      className="offer-modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby={titleId}
      onClick={onClose}
    >
      <div className="offer-modal__panel" onClick={(e) => e.stopPropagation()}>
        <button
          type="button"
          className="offer-modal__close"
          aria-label={t.offerModalClose}
          onClick={onClose}
        >
          ×
        </button>

        {cover && (
          <div className="offer-modal__media">
            <img src={cover} alt="" />
            <span className="offer-cover-badge">{t.offerBadge}</span>
          </div>
        )}

        <div className="offer-modal__body">
          <p className="eyebrow">{stay.name}</p>
          <h2 id={titleId}>{offer.label || t.offerBadge}</h2>

          <p className="offer-modal__price">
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

          <dl className="offer-modal__meta">
            {from && (
              <div>
                <dt>{t.offerValidFrom}</dt>
                <dd>{from}</dd>
              </div>
            )}
            {until && (
              <div>
                <dt>{t.offerValidUntilLabel}</dt>
                <dd>{until}</dd>
              </div>
            )}
            {offer.min_nights > 1 && (
              <div>
                <dt>{t.offerMinStay}</dt>
                <dd>{t.priceMinNights.replace('{n}', String(offer.min_nights))}</dd>
              </div>
            )}
          </dl>

          {offer.notes ? (
            <div className="offer-modal__notes">
              <h3>{t.offerDetails}</h3>
              <p>{offer.notes}</p>
            </div>
          ) : (
            <p className="offer-modal__hint">{t.offerModalHint}</p>
          )}

          <div className="offer-modal__actions">
            <button
              type="button"
              className="btn btn-ghost"
              onClick={() => {
                onClose?.()
                onOpenStay?.(stay.slug)
              }}
            >
              {t.offersViewStay}
            </button>
            <button
              type="button"
              className="btn btn-primary"
              onClick={() => {
                onClose?.()
                onBook?.(stay.id)
              }}
            >
              {t.bookCta}
            </button>
          </div>
        </div>
      </div>
    </div>,
    document.body,
  )
}
