import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useInView } from '../hooks/useInView.js'
import { localeForLang } from '../i18n.js'
import { todayIso } from '../theme/resolveTheme.js'

/** Sentinel: reserve entire complex (all cabins free). */
export const COMPLEX_ACC_ID = 0

const POLL_MS = 20000

function resolveAccId(selectedId, stays) {
  if (selectedId != null) return selectedId
  return stays[0]?.id
}

function weekdayLabels(lang) {
  const locale = localeForLang(lang)
  // Monday-first short names
  return Array.from({ length: 7 }, (_, i) => {
    const d = new Date(Date.UTC(2024, 0, 1 + i)) // Mon 2024-01-01
    return new Intl.DateTimeFormat(locale, { weekday: 'short', timeZone: 'UTC' }).format(d)
  })
}

function dayStatus(date, blocks) {
  let best = null
  let bestRank = 0
  const rank = { booked: 3, blocked: 2, hold: 1 }
  for (const b of blocks) {
    if (date >= b.start_date && date <= b.end_date) {
      const r = rank[b.status] || 0
      if (r > bestRank) {
        best = b.status
        bestRank = r
      }
    }
  }
  return best
}

function shiftMonth(ym, delta) {
  const [y, m] = ym.split('-').map(Number)
  const d = new Date(y, m - 1 + delta, 1)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

function addDays(iso, days) {
  const d = new Date(`${iso}T12:00:00`)
  d.setDate(d.getDate() + days)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

function rangeHasBusy(checkIn, checkOut, blocks) {
  if (!checkIn || !checkOut || checkOut <= checkIn) return true
  // Nights occupied: check_in .. check_out-1
  let cursor = checkIn
  while (cursor < checkOut) {
    const status = dayStatus(cursor, blocks)
    if (status === 'blocked' || status === 'booked') return true
    cursor = addDays(cursor, 1)
  }
  return false
}

function inStayRange(date, checkIn, checkOut) {
  return Boolean(checkIn && checkOut && date >= checkIn && date < checkOut)
}

export default function AvailabilityCalendar({
  t,
  lang,
  stays,
  selectedId,
  onSelectStay,
  checkIn = '',
  checkOut = '',
  onDatesChange,
}) {
  const [ref, visible] = useInView({ threshold: 0.12 })
  const [ym, setYm] = useState(() => {
    const now = new Date()
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
  })
  const [blocks, setBlocks] = useState([])
  const [loading, setLoading] = useState(false)
  const [refreshing, setRefreshing] = useState(false)
  const [updatedAt, setUpdatedAt] = useState(null)
  const [hoverDate, setHoverDate] = useState(null)
  const [tick, setTick] = useState(0)
  const hasLoadedRef = useRef(false)
  const today = todayIso()

  const accId = resolveAccId(selectedId, stays)

  const loadBlocks = useCallback(
    (opts = {}) => {
      if (accId == null) return undefined
      const { silent = false, signal } = opts
      if (!silent && !hasLoadedRef.current) setLoading(true)
      if (silent) setRefreshing(true)

      const url =
        `${import.meta.env.BASE_URL}api/availability.php?accommodation_id=${accId}&ym=${ym}&_=${Date.now()}`.replace(
          /\/{2,}/g,
          '/',
        )

      return fetch(url, {
        signal,
        cache: 'no-store',
        headers: { 'Cache-Control': 'no-cache', Pragma: 'no-cache' },
      })
        .then((r) => r.json())
        .then((data) => {
          if (signal?.aborted) return
          if (data?.ok) {
            setBlocks(Array.isArray(data.blocks) ? data.blocks : [])
            setUpdatedAt(data.generated_at || new Date().toISOString())
            hasLoadedRef.current = true
          }
          // Keep previous blocks on soft failure / offline
        })
        .catch((err) => {
          if (err?.name === 'AbortError') return
          // Keep previous blocks so a flaky request does not blank the calendar
        })
        .finally(() => {
          if (signal?.aborted) return
          setLoading(false)
          setRefreshing(false)
        })
    },
    [accId, ym],
  )

  useEffect(() => {
    hasLoadedRef.current = false
  }, [accId, ym])

  useEffect(() => {
    if (accId == null) return undefined
    const controller = new AbortController()
    loadBlocks({ silent: hasLoadedRef.current, signal: controller.signal })
    return () => controller.abort()
  }, [accId, ym, loadBlocks, tick])

  // Live refresh while the calendar is on screen + when the tab regains focus
  useEffect(() => {
    if (accId == null || !visible) return undefined
    const poll = window.setInterval(() => setTick((n) => n + 1), POLL_MS)
    const bump = () => {
      if (document.visibilityState === 'visible') setTick((n) => n + 1)
    }
    window.addEventListener('focus', bump)
    document.addEventListener('visibilitychange', bump)
    return () => {
      window.clearInterval(poll)
      window.removeEventListener('focus', bump)
      document.removeEventListener('visibilitychange', bump)
    }
  }, [accId, visible])

  // Keep visible month near selected check-in
  useEffect(() => {
    if (checkIn && checkIn.slice(0, 7) !== ym) {
      setYm(checkIn.slice(0, 7))
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps -- only jump when checkIn changes
  }, [checkIn])

  const cells = useMemo(() => {
    const start = new Date(`${ym}-01T12:00:00`)
    const daysInMonth = new Date(start.getFullYear(), start.getMonth() + 1, 0).getDate()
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
    return d.toLocaleDateString(localeForLang(lang), {
      month: 'long',
      year: 'numeric',
    })
  }, [ym, lang])

  const previewOut = useMemo(() => {
    if (checkIn && !checkOut && hoverDate && hoverDate > checkIn) return hoverDate
    return checkOut
  }, [checkIn, checkOut, hoverDate])

  function isSelectable(cell) {
    if (cell.empty || !cell.date) return false
    if (cell.date < today) return false
    if (cell.status === 'blocked' || cell.status === 'booked') return false
    return true
  }

  function handleDayClick(cell) {
    if (!isSelectable(cell) || !onDatesChange) return
    const date = cell.date

    // Start new range
    if (!checkIn || (checkIn && checkOut)) {
      onDatesChange({ checkIn: date, checkOut: '' })
      return
    }

    // Same day = reset start
    if (date === checkIn) {
      onDatesChange({ checkIn: '', checkOut: '' })
      return
    }

    // Earlier day becomes new check-in
    if (date < checkIn) {
      onDatesChange({ checkIn: date, checkOut: '' })
      return
    }

    // Complete range (check-out exclusive)
    if (rangeHasBusy(checkIn, date, blocks)) {
      onDatesChange({ checkIn: date, checkOut: '' })
      return
    }

    onDatesChange({ checkIn, checkOut: date })
  }

  function dayClass(cell) {
    const parts = ['pub-cal-day']
    if (cell.status) parts.push(`is-${cell.status}`)
    if (!isSelectable(cell)) parts.push('is-disabled')
    else parts.push('is-pickable')

    if (cell.date === checkIn) parts.push('is-checkin')
    if (checkOut && cell.date === checkOut) parts.push('is-checkout')
    if (previewOut && inStayRange(cell.date, checkIn, previewOut)) parts.push('is-in-range')
    if (checkIn && !checkOut && hoverDate === cell.date && cell.date > checkIn) {
      parts.push('is-hover-out')
    }
    return parts.join(' ')
  }

  const selectionHint = (() => {
    if (checkIn && checkOut) {
      return t.calRangeSelected
        .replace('{in}', checkIn)
        .replace('{out}', checkOut)
    }
    if (checkIn) return t.calPickCheckout
    return t.calPickCheckin
  })()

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
              value={accId != null ? accId : ''}
              onChange={(e) => onSelectStay?.(Number(e.target.value))}
            >
              <option value={COMPLEX_ACC_ID}>{t.bookWholeComplex}</option>
              {stays.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </label>
          <div className="availability-month-nav">
            <button
              type="button"
              className="btn btn-ghost btn-on-light"
              aria-label={t.calPrevMonth}
              onClick={() => setYm(shiftMonth(ym, -1))}
            >
              ←
            </button>
            <strong>{monthLabel}</strong>
            <button
              type="button"
              className="btn btn-ghost btn-on-light"
              aria-label={t.calNextMonth}
              onClick={() => setYm(shiftMonth(ym, 1))}
            >
              →
            </button>
          </div>
        </div>

        <p className="cal-select-hint" role="status">
          {selectionHint}
        </p>

        <div className="cal-live-bar">
          {loading && <p className="form-note">{t.calLoading}</p>}
          {!loading && refreshing && <p className="form-note">{t.calRefreshing}</p>}
          {!loading && !refreshing && updatedAt && (
            <p className="form-note">
              {t.calUpdated.replace(
                '{time}',
                new Date(updatedAt).toLocaleTimeString(localeForLang(lang), {
                  hour: '2-digit',
                  minute: '2-digit',
                  second: '2-digit',
                }),
              )}
            </p>
          )}
          <button
            type="button"
            className="btn btn-ghost btn-on-light cal-refresh-btn"
            onClick={() => setTick((n) => n + 1)}
            disabled={loading || refreshing}
          >
            {t.calRefresh}
          </button>
        </div>

        <div className="pub-cal-grid" aria-hidden={loading && !hasLoadedRef.current}>
          {weekdayLabels(lang).map((d) => (
            <div key={d} className="pub-cal-head">
              {d}
            </div>
          ))}
          {cells.map((cell) =>
            cell.empty ? (
              <div key={cell.key} className="pub-cal-day is-muted" />
            ) : (
              <button
                key={cell.key}
                type="button"
                className={dayClass(cell)}
                disabled={!isSelectable(cell)}
                title={
                  cell.status
                    ? t[`cal_${cell.status}`] || cell.status
                    : cell.date === checkIn
                      ? t.bookCheckIn
                      : cell.date === checkOut
                        ? t.bookCheckOut
                        : t.calFree
                }
                onClick={() => handleDayClick(cell)}
                onMouseEnter={() => setHoverDate(cell.date)}
                onMouseLeave={() => setHoverDate(null)}
              >
                <strong>{cell.day}</strong>
                {cell.status && <span>{t[`cal_${cell.status}`] || cell.status}</span>}
                {!cell.status && cell.date === checkIn && <span>{t.bookCheckIn}</span>}
                {!cell.status && checkOut && cell.date === checkOut && (
                  <span>{t.bookCheckOut}</span>
                )}
              </button>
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
          <li>
            <i className="is-range" /> {t.calSelectedRange}
          </li>
        </ul>

        <div className="availability-actions">
          {(checkIn || checkOut) && (
            <button
              type="button"
              className="btn btn-ghost btn-on-light"
              onClick={() => onDatesChange?.({ checkIn: '', checkOut: '' })}
            >
              {t.calClearDates}
            </button>
          )}
          <a className="btn btn-primary" href="#booking">
            {checkIn && checkOut ? t.calContinueBooking : t.bookCta}
          </a>
        </div>
      </div>
    </section>
  )
}
