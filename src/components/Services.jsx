import { useInView } from '../hooks/useInView.js'
import {
  ATV_SLUG,
  GASTRONOMIE_SLUG,
  ZONA_RELAXARE_SLUG,
} from '../data/facilities.js'
import { pathHref } from '../seo.js'

const items = [
  { title: 'service1Title', body: 'service1Body', icon: 'leaf' },
  {
    title: 'serviceAtvTitle',
    body: 'serviceAtvBody',
    icon: 'atv',
    facilitySlug: ATV_SLUG,
  },
  {
    title: 'service3Title',
    body: 'service3Body',
    icon: 'cup',
    facilitySlug: GASTRONOMIE_SLUG,
  },
  {
    title: 'service4Title',
    body: 'service4Body',
    icon: 'wave',
    facilitySlug: ZONA_RELAXARE_SLUG,
  },
]

function Icon({ name }) {
  if (name === 'leaf') {
    return (
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path
          d="M5 19C5 11 11 5 19 5C19 13 13 19 5 19Z"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.5"
        />
        <path d="M5 19C9 15 13 11 19 5" fill="none" stroke="currentColor" strokeWidth="1.5" />
      </svg>
    )
  }
  if (name === 'home') {
    return (
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path
          d="M4 11.5L12 5L20 11.5V20H14V15H10V20H4V11.5Z"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.5"
          strokeLinejoin="round"
        />
      </svg>
    )
  }
  if (name === 'cup') {
    return (
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path
          d="M6 8H15V13C15 15.2 13.2 17 11 17H10C7.8 17 6 15.2 6 13V8Z"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.5"
        />
        <path d="M15 9H17.5C18.9 9 20 10.1 20 11.5S18.9 14 17.5 14H15" fill="none" stroke="currentColor" strokeWidth="1.5" />
        <path d="M8 20H14" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" />
      </svg>
    )
  }
  if (name === 'atv') {
    return (
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="7" cy="16" r="2.5" fill="none" stroke="currentColor" strokeWidth="1.5" />
        <circle cx="17" cy="16" r="2.5" fill="none" stroke="currentColor" strokeWidth="1.5" />
        <path
          d="M4.5 16H3.5L5 11H10L11.5 8H15L16.5 11H19.5L20.5 16H19.5"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.5"
          strokeLinejoin="round"
        />
        <path d="M10 11H14.5" fill="none" stroke="currentColor" strokeWidth="1.5" />
      </svg>
    )
  }
  return (
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path
        d="M3 14C6 11 9 11 12 14C15 17 18 17 21 14"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.5"
        strokeLinecap="round"
      />
      <path
        d="M3 18C6 15 9 15 12 18C15 21 18 21 21 18"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.5"
        strokeLinecap="round"
      />
    </svg>
  )
}

export default function Services({ t, onOpenFacility }) {
  const [ref, visible] = useInView({ threshold: 0.15 })

  return (
    <section
      id="services"
      ref={ref}
      className={`section services${visible ? ' is-visible' : ''}`}
      aria-labelledby="services-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.servicesEyebrow}</p>
        <h2 id="services-title">{t.servicesTitle}</h2>
        <p className="section-lead">{t.servicesLead}</p>
      </div>

      <div className="services-grid">
        {items.map((item, index) => {
          const isLink = Boolean(item.facilitySlug)
          const Tag = isLink ? 'a' : 'article'
          const linkProps = isLink
            ? {
                href: pathHref(`/facility/${item.facilitySlug}`),
                onClick: (e) => {
                  e.preventDefault()
                  onOpenFacility?.(item.facilitySlug)
                },
              }
            : {}
          return (
            <Tag
              key={item.title}
              className={`service-card${isLink ? ' service-card--link' : ''}`}
              style={{ '--delay': `${index * 80}ms` }}
              {...linkProps}
            >
              <div className="service-icon">
                <Icon name={item.icon} />
              </div>
              <h3>{t[item.title]}</h3>
              <p>{t[item.body]}</p>
              {isLink && (
                <span className="service-card__cta">
                  {item.facilitySlug === ATV_SLUG
                    ? t.facilityAtvViewPhotos
                    : item.facilitySlug === GASTRONOMIE_SLUG
                      ? t.facilityFoodViewPhotos
                      : t.facilityViewPhotos}
                </span>
              )}
            </Tag>
          )
        })}
      </div>
    </section>
  )
}
