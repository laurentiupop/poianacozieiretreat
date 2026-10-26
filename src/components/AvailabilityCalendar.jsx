import { useEffect, useMemo, useState } from 'react'
import { useInView } from '../hooks/useInView.js'

const WEEKDAYS = {
  ro: ['Lu', 'Ma', 'Mi', 'Jo', 'Vi', 'Sâ', 'Du'],
  en: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
}

function dayStatus(date, blocks) {
  for (const b of blocks) {
    if (date >= b.start_date && date <= b.end_date) return b.status
  }
  return null
}

function shiftMonth(ym, delta) {
  const [y, m] = ym.split('-').map(Number)
  const d = new Date(y, m - 1 + delta, 1)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

export default function AvailabilityCalendar({ t, lang, stays, selectedId, onSelectStay }) {
  const [ref, visible] = useInView({ threshold: 0.12 })
  const [ym, setYm] = useState(() => {
    const now = new Date()
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
  })
  const [blocks, setBlocks] = useState([])
  const [loading, setLoading] = useState(false)

  const accId = selectedId || stays[0]?.id

  useEffect(() => {
    if (!accId) return undefined
    const controller = new AbortController()
    setLoading(true)
    const url =
      `${import.meta.env.BASE_URL}api/availability.php?accommodation_id=${accId}&ym=${ym}`.replace(
        /\/{2,}/g,
        '/',
      )
    fetch(url, { signal: controller.signal })
      .then((r) => r.json())
      .then((data) => {
        if (data?.ok) setBlocks(data.blocks || [])
        else setBlocks([])
      })
      .catch(() => setBlocks([]))
      .finally(() => setLoading(false))
    return () => controller.abort()
  }, [accId, ym])

  const cells = useMemo(() => {
    const start = new Date(`${ym}-01T12:00:00`)
    const daysInMonth = new Date(start.getFullYear(), start.getMonth() + 1, 0).getDate()
    // Monday=0 ... Sunday=6
    let weekday = start.getDay() - 1
    if (weekday < 0) weekday = 6
    const out = []
    for (let i = 0; i < weekday; i += 1) out.push({ key: `e${i}`, empty: true })
    for (let day = 1; day <= daysInMonth; day += 1) {
      const date = `${ym}-${String(day).padStart(2, '0')}`
      out.push({ key: date, day, date, status: dayStatus(date, blocks) })
    }
    return out
  }, [ym, blocks])

  const monthLabel = useMemo(() => {
    const d = new Date(`${ym}-01T12:00:00`)
    return d.toLocaleDateString(lang === 'en' ? 'en-GB' : 'ro-RO', {
      month: 'long',
      year: 'numeric',
    })
  }, [ym, lang])

  return (
    <section
      id="availability"
      ref={ref}
      className={`section availability${visible ? ' is-visible' : ''}`}
      aria-labelledby="availability-title"
    >
      <div className="section-heading">
        <p className="eyebrow">{t.calEyebrow}</p>
        <h2 id="availability-title">{t.calTitle}</h2>
        <p className="section-lead">{t.calLead}</p>
      </div>

      <div className="availability-panel">
        <div className="availability-controls">
          <label className="field">
            <span>{t.bookStay}</span>
            <select
              value={accId || ''}
              onChange={(e) => onSelectStay?.(Number(e.target.value))}
            >
              {stays.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </label>
          <div className="availability-month-nav">
            <button type="button" className="btn btn-ghost" onClick={() => setYm(shiftMonth(ym, -1))}>
              ←
            </button>
            <strong>{monthLabel}</strong>
            <button type="button" className="btn btn-ghost" onClick={() => setYm(shiftMonth(ym, 1))}>
              →
            </button>
          </div>
        </div>

        {loading && <p className="form-note">{t.calLoading}</p>}

        <div className="pub-cal-grid" aria-hidden={loading}>
          {(WEEKDAYS[lang] || WEEKDAYS.ro).map((d) => (
            <div key={d} className="pub-cal-head">
              {d}
            </div>
          ))}
          {cells.map((cell) =>
            cell.empty ? (
              <div key={cell.key} className="pub-cal-day is-muted" />
            ) : (
              <div
                key={cell.key}
                className={`pub-cal-day${cell.status ? ` is-${cell.status}` : ''}`}
                title={cell.status || t.calFree}
              >
                <strong>{cell.day}</strong>
                {cell.status && <span>{t[`cal_${cell.status}`] || cell.status}</span>}
              </div>
            ),
          )}
        </div>

        <ul className="cal-legend">
          <li>
            <i className="is-free" /> {t.calFree}
          </li>
          <li>
            <i className="is-hold" /> {t.cal_hold}
          </li>
          <li>
            <i className="is-booked" /> {t.cal_booked}
          </li>
          <li>
            <i className="is-blocked" /> {t.cal_blocked}
          </li>
        </ul>

        <a className="btn btn-primary" href="#booking">
          {t.bookCta}
        </a>
      </div>
    </section>
  )
}
