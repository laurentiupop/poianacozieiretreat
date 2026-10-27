import { useInView } from '../hooks/useInView.js'
import { allFacilities } from '../data/facilities.js'
import { pathHref } from '../seo.js'

export default function FacilityTeaser({ t, onOpen }) {
  const [ref, visible] = useInView({ threshold: 0.1 })
  const facilities = allFacilities()
  if (!facilities.length) return null

  return (
    <section
      id="experiences"
      ref={ref}
      className={`section facility-teaser facility-teaser--list${visible ? ' is-visible' : ''}`}
      aria-labelledby="facility-teaser-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.facilityEyebrow}</p>
        <h2 id="facility-teaser-title">{t.experiencesTitle}</h2>
        <p className="section-lead">{t.experiencesLead}</p>
      </div>

      <div className="facility-teaser-list">
        {facilities.map((facility, index) => (
          <article
            key={facility.slug}
            id={facility.sectionId}
            className="facility-teaser__grid"
            style={{ '--delay': `${index * 90}ms` }}
          >
            <a
              className="facility-teaser__media"
              href={pathHref(`/facility/${facility.slug}`)}
              onClick={(e) => {
                e.preventDefault()
                onOpen?.(facility.slug)
              }}
            >
              <img src={facility.cover} alt={t[facility.copy.title]} loading="lazy" decoding="async" />
            </a>
            <div className="facility-teaser__copy">
              <p className="eyebrow">{t[facility.copy.aboutEyebrow]}</p>
              <h3>{t[facility.copy.title]}</h3>
              <p className="section-lead">{t[facility.copy.lead]}</p>
              <p>{t[facility.copy.teaserBody]}</p>
              <ul className="facility-teaser__features">
                {t[facility.copy.features].slice(0, 4).map((item) => (
                  <li key={item}>{item}</li>
                ))}
              </ul>
              <a
                className="btn btn-primary"
                href={pathHref(`/facility/${facility.slug}`)}
                onClick={(e) => {
                  e.preventDefault()
                  onOpen?.(facility.slug)
                }}
              >
                {t[facility.copy.viewCta]}
              </a>
            </div>
          </article>
        ))}
      </div>
    </section>
  )
}
