import { useInView } from '../hooks/useInView.js'

const stays = [
  {
    key: '1',
    title: 'stay1Title',
    lead: 'stay1Lead',
    body: 'stay1Body',
    features: 'stay1Features',
  },
  {
    key: '2',
    title: 'stay2Title',
    lead: 'stay2Lead',
    body: 'stay2Body',
    features: 'stay2Features',
  },
  {
    key: '3',
    title: 'stay3Title',
    lead: 'stay3Lead',
    body: 'stay3Body',
    features: 'stay3Features',
  },
]

export default function Accommodations({ t }) {
  const [ref, visible] = useInView({ threshold: 0.12 })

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
        {stays.map((stay, index) => (
          <article
            key={stay.key}
            className="stay-card"
            style={{ '--delay': `${index * 90}ms` }}
          >
            <p className="stay-index">0{stay.key}</p>
            <h3>{t[stay.title]}</h3>
            <p className="stay-lead">{t[stay.lead]}</p>
            <p className="stay-body">{t[stay.body]}</p>
            <ul className="stay-features">
              {t[stay.features].map((item) => (
                <li key={item}>{item}</li>
              ))}
            </ul>
            <a className="btn btn-primary stay-book" href="#booking">
              {t.bookCta}
            </a>
          </article>
        ))}
      </div>
    </section>
  )
}
