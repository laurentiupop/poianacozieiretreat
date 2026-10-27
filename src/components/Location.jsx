import { useInView } from '../hooks/useInView.js'
import { GOOGLE_PLACE, googleMapsEmbedSrc } from '../data/location.js'

function Stars({ value = 5 }) {
  const full = Math.round(Math.min(5, Math.max(0, value)))
  return (
    <span className="location-stars" aria-hidden="true">
      {Array.from({ length: 5 }, (_, i) => (
        <span key={i} className={i < full ? 'is-on' : ''}>
          ★
        </span>
      ))}
    </span>
  )
}

export default function Location({ t, lang = 'ro' }) {
  const [ref, visible] = useInView({ threshold: 0.12 })
  const countLabel = t.locationReviewsCount.replace(
    '{n}',
    String(GOOGLE_PLACE.reviewCount),
  )

  return (
    <section
      id="location"
      ref={ref}
      className={`section location${visible ? ' is-visible' : ''}`}
      aria-labelledby="location-title"
    >
      <div className="section-heading location-heading">
        <p className="eyebrow">{t.locationEyebrow}</p>
        <h2 id="location-title">{t.locationTitle}</h2>
        <p className="section-lead">{t.locationLead}</p>
      </div>

      <div className="location-grid">
        <div className="location-map">
          <iframe
            title={t.locationMapTitle}
            src={googleMapsEmbedSrc(lang)}
            loading="lazy"
            referrerPolicy="no-referrer-when-downgrade"
            allowFullScreen
          />
        </div>

        <aside className="location-reviews">
          <p className="location-place">{GOOGLE_PLACE.name}</p>
          <p className="location-address">{GOOGLE_PLACE.address}</p>

          <div className="location-rating" aria-label={`${GOOGLE_PLACE.rating} / 5 · ${countLabel}`}>
            <strong className="location-score">{GOOGLE_PLACE.rating.toFixed(1)}</strong>
            <div>
              <Stars value={GOOGLE_PLACE.rating} />
              <p className="location-count">{countLabel}</p>
            </div>
          </div>

          <p className="location-note">{t.locationReviewsNote}</p>

          <div className="location-actions">
            <a
              className="btn btn-primary"
              href={GOOGLE_PLACE.reviewsUrl}
              target="_blank"
              rel="noopener noreferrer"
            >
              {t.locationSeeReviews}
            </a>
            <a
              className="btn btn-ghost location-btn-dark"
              href={GOOGLE_PLACE.mapsUrl}
              target="_blank"
              rel="noopener noreferrer"
            >
              {t.locationOpenMaps}
            </a>
            <a
              className="btn btn-ghost location-btn-dark"
              href={GOOGLE_PLACE.writeReviewUrl}
              target="_blank"
              rel="noopener noreferrer"
            >
              {t.locationWriteReview}
            </a>
          </div>
        </aside>
      </div>
    </section>
  )
}
