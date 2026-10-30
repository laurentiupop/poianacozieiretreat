import { useInView } from '../hooks/useInView.js'

const media = (file) =>
  `${import.meta.env.BASE_URL}media/explore/${file}`.replace(/\/{2,}/g, '/')

const activities = [
  { title: 'exploreAct1Title', body: 'exploreAct1Body' },
  { title: 'exploreAct2Title', body: 'exploreAct2Body' },
  { title: 'exploreAct3Title', body: 'exploreAct3Body' },
  { title: 'exploreAct4Title', body: 'exploreAct4Body' },
]

export default function Explore({ t }) {
  const [ref, visible] = useInView({ threshold: 0.12 })

  return (
    <section
      id="explore"
      ref={ref}
      className={`section explore${visible ? ' is-visible' : ''}`}
      aria-labelledby="explore-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.exploreEyebrow}</p>
        <h2 id="explore-title">{t.exploreTitle}</h2>
        <p className="section-lead">{t.exploreLead}</p>
      </div>

      <div className="explore-story">
        <figure className="explore-story__media">
          <img
            src={media('poiana-view.jpg')}
            alt={t.exploreImgPoiana}
            loading="lazy"
            decoding="async"
          />
        </figure>
        <div className="explore-story__copy">
          <p className="eyebrow">{t.exploreHistoryEyebrow}</p>
          <h3>{t.exploreHistoryTitle}</h3>
          <p>{t.exploreHistoryP1}</p>
          <p>{t.exploreHistoryP2}</p>
          <p>{t.exploreHistoryP3}</p>
        </div>
      </div>

      <div className="explore-do">
        <div className="explore-do__intro">
          <h3>{t.exploreDoTitle}</h3>
          <p>{t.exploreDoLead}</p>
        </div>
        <ul className="explore-do__list">
          {activities.map((item, index) => (
            <li key={item.title} style={{ '--delay': `${index * 70}ms` }}>
              <strong>{t[item.title]}</strong>
              <p>{t[item.body]}</p>
            </li>
          ))}
        </ul>
      </div>

      <div className="explore-gallery" aria-hidden="true">
        <img src={media('cozia-autumn.jpg')} alt="" loading="lazy" decoding="async" />
        <img src={media('stone-arch.jpg')} alt="" loading="lazy" decoding="async" />
        <img src={media('cozia-valley.jpg')} alt="" loading="lazy" decoding="async" />
      </div>

      <p className="explore-note">{t.exploreNote}</p>
    </section>
  )
}
