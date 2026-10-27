import { useInView } from '../hooks/useInView.js'
import { ZONA_RELAXARE_SLUG, facilityForSlug } from '../data/facilities.js'

export default function FacilityTeaser({ t, onOpen }) {
  const [ref, visible] = useInView({ threshold: 0.12 })
  const facility = facilityForSlug(ZONA_RELAXARE_SLUG)
  if (!facility) return null

  return (
    <section
      id="relax"
      ref={ref}
      className={`section facility-teaser${visible ? ' is-visible' : ''}`}
      aria-labelledby="facility-teaser-title"
    >
      <div className="facility-teaser__grid">
        <a
          className="facility-teaser__media"
          href={`#facility/${facility.slug}`}
          onClick={(e) => {
            e.preventDefault()
            onOpen?.(facility.slug)
          }}
        >
          <img src={facility.cover} alt="" loading="lazy" decoding="async" />
        </a>
        <div className="facility-teaser__copy">
          <p className="eyebrow">{t.facilityEyebrow}</p>
          <h2 id="facility-teaser-title">{t.facilityRelaxTitle}</h2>
          <p className="section-lead">{t.facilityRelaxLead}</p>
          <p>{t.facilityRelaxTeaserBody}</p>
          <ul className="facility-teaser__features">
            {t.facilityRelaxFeatures.slice(0, 4).map((item) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
          <a
            className="btn btn-primary"
            href={`#facility/${facility.slug}`}
            onClick={(e) => {
              e.preventDefault()
              onOpen?.(facility.slug)
            }}
          >
            {t.facilityViewPhotos}
          </a>
        </div>
      </div>
    </section>
  )
}
