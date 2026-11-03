import { useEffect, useMemo, useState } from 'react'
import { localeForLang } from '../i18n.js'
import { COMPLEX_ACC_ID } from './AvailabilityCalendar.jsx'
import ToastNotice from './ToastNotice.jsx'

const initial = {
  accommodation_id: '',
  name: '',
  email: '',
  phone: '',
  check_in: '',
  check_out: '',
  guests: 2,
  message: '',
  website: '',
}

/** Nights required to unlock one complimentary usually-paid extra. */
const PERK_MIN_NIGHTS = 4
/** Preferred default complimentary extra (jacuzzi / relax zone). */
const DEFAULT_PERK_SLUG = 'zona-relaxare'

function resolveStayId(selectedId, stays) {
  if (selectedId != null) return selectedId
  return stays[0]?.id
}

function parseAccId(value) {
  if (value === '' || value == null) return null
  const n = Number(value)
  return Number.isFinite(n) ? n : null
}

function nightsBetween(checkIn, checkOut) {
  if (!checkIn || !checkOut) return 0
  const a = new Date(`${checkIn}T12:00:00`)
  const b = new Date(`${checkOut}T12:00:00`)
  const diff = Math.round((b - a) / 86400000)
  return diff > 0 ? diff : 0
}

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

function activityQty(activity, guests, nights) {
  if (activity.unit === 'per_person') return Math.max(1, guests)
  if (activity.unit === 'per_night') return Math.max(1, nights)
  return 1
}

function activityIsOnRequest(activity) {
  return activity.unit === 'on_request'
}

function activityUnitLabel(unit, t) {
  if (unit === 'per_person') return t.bookActivityPerPerson
  if (unit === 'per_night') return t.bookActivityPerNight
  if (unit === 'per_hour') return t.bookActivityPerHour
  if (unit === 'on_request') return t.bookActivityOnRequest
  return t.bookActivityPerBooking
}

function activityPriceLabel(activity, lang, t) {
  if (activityIsOnRequest(activity)) return t.bookActivityOnRequest
  return `${formatPrice(activity.price, activity.currency, lang)} · ${activityUnitLabel(activity.unit, t)}`
}

function perkIncludedLabel(activity, t) {
  if (activity.slug === DEFAULT_PERK_SLUG) return t.bookPerkSessionIncluded
  return t.bookPerkIncluded
}

function defaultPerkId(activities) {
  if (!activities.length) return null
  const jacuzzi = activities.find((a) => a.slug === DEFAULT_PERK_SLUG)
  return jacuzzi?.id ?? activities[0].id
}

export default function BookingRequest({
  t,
  lang,
  stays,
  selectedId,
  onSelectStay,
  checkIn = '',
  checkOut = '',
  onDatesChange,
}) {
  const [form, setForm] = useState(initial)
  const [activityIds, setActivityIds] = useState([])
  const [perkId, setPerkId] = useState(null)
  const [activities, setActivities] = useState([])
  const [status, setStatus] = useState(null)
  const [sending, setSending] = useState(false)
  const [availability, setAvailability] = useState(null)

  useEffect(() => {
    const nextId = resolveStayId(selectedId, stays)
    if (nextId == null) return
    setForm((prev) => ({
      ...prev,
      accommodation_id: String(nextId),
    }))
  }, [stays, selectedId])

  useEffect(() => {
    setForm((prev) => {
      if (prev.check_in === checkIn && prev.check_out === checkOut) return prev
      return { ...prev, check_in: checkIn || '', check_out: checkOut || '' }
    })
  }, [checkIn, checkOut])

  useEffect(() => {
    const controller = new AbortController()
    const url = `${import.meta.env.BASE_URL}api/activities.php?lang=${lang}`.replace(
      /\/{2,}/g,
      '/',
    )
    fetch(url, { signal: controller.signal })
      .then((r) => r.json())
      .then((data) => {
        if (data?.ok && Array.isArray(data.items)) setActivities(data.items)
        else setActivities([])
      })
      .catch(() => setActivities([]))
    return () => controller.abort()
  }, [lang])

  const isComplex = parseAccId(form.accommodation_id) === COMPLEX_ACC_ID
  const selectedStay = stays.find((s) => String(s.id) === String(form.accommodation_id))
  const topPrice = selectedStay?.prices?.[0]
  const nights = nightsBetween(form.check_in, form.check_out)
  const guests = Number(form.guests) || 2
  const perkEligible = nights >= PERK_MIN_NIGHTS && activities.length > 0

  // When 4+ nights unlock, preselect jacuzzi (or first activity) if none chosen yet.
  useEffect(() => {
    if (!perkEligible) {
      setPerkId(null)
      return
    }
    setPerkId((prev) => {
      if (prev != null && activities.some((a) => a.id === prev)) return prev
      return defaultPerkId(activities)
    })
  }, [perkEligible, activities])

  const activePerkId = perkEligible ? perkId : null

  const stayEstimate = (() => {
    if (nights <= 0) return null
    if (isComplex) {
      const sum = stays.reduce((acc, s) => {
        const p = s.prices?.[0]?.price_per_night
        return typeof p === 'number' ? acc + p * nights : acc
      }, 0)
      return sum > 0 ? sum : null
    }
    return topPrice ? topPrice.price_per_night * nights : null
  })()
  const estimateCurrency =
    (isComplex ? stays.find((s) => s.prices?.[0]?.currency)?.prices?.[0]?.currency : null) ||
    topPrice?.currency ||
    'RON'

  const paidActivityIds = useMemo(
    () => activityIds.filter((id) => id !== activePerkId),
    [activityIds, activePerkId],
  )
  const selectedPaidActivities = activities.filter((a) => paidActivityIds.includes(a.id))
  const activitiesTotal = selectedPaidActivities.reduce((sum, a) => {
    if (activityIsOnRequest(a)) return sum
    const qty = activityQty(a, guests, nights || 1)
    return sum + a.price * qty
  }, 0)

  const submitActivityIds = useMemo(() => {
    const ids = [...paidActivityIds]
    if (activePerkId != null && !ids.includes(activePerkId)) ids.push(activePerkId)
    return ids
  }, [paidActivityIds, activePerkId])

  useEffect(() => {
    if (!form.accommodation_id || !form.check_in || !form.check_out) {
      setAvailability(null)
      return undefined
    }
    if (form.check_out <= form.check_in) {
      setAvailability(null)
      return undefined
    }
    const controller = new AbortController()
    const url =
      `${import.meta.env.BASE_URL}api/availability.php?accommodation_id=${form.accommodation_id}&check_in=${form.check_in}&check_out=${form.check_out}&_=${Date.now()}`.replace(
        /\/{2,}/g,
        '/',
      )
    fetch(url, {
      signal: controller.signal,
      cache: 'no-store',
      headers: { 'Cache-Control': 'no-cache', Pragma: 'no-cache' },
    })
      .then((r) => r.json())
      .then((data) => {
        if (data?.ok && typeof data.available === 'boolean') {
          setAvailability(data.available)
        } else if (!data?.offline) {
          setAvailability(null)
        }
      })
      .catch((err) => {
        if (err?.name === 'AbortError') return
        setAvailability(null)
      })
    return () => controller.abort()
  }, [form.accommodation_id, form.check_in, form.check_out])

  function update(field) {
    return (event) => {
      const value = event.target.value
      setForm((prev) => ({ ...prev, [field]: value }))
      if (field === 'accommodation_id') {
        const id = parseAccId(value)
        if (id != null) onSelectStay?.(id)
      }
      if (field === 'check_in') {
        onDatesChange?.({ checkIn: value, checkOut: form.check_out })
      }
      if (field === 'check_out') {
        onDatesChange?.({ checkIn: form.check_in, checkOut: value })
      }
    }
  }

  function toggleActivity(id) {
    if (id === activePerkId) return
    setActivityIds((prev) =>
      prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
    )
  }

  async function onSubmit(event) {
    event.preventDefault()
    setStatus(null)
    setSending(true)
    try {
      const url = `${import.meta.env.BASE_URL}api/reservations.php`.replace(/\/{2,}/g, '/')
      const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          ...form,
          accommodation_id: parseAccId(form.accommodation_id),
          guests: Number(form.guests) || 2,
          activity_ids: submitActivityIds,
          complimentary_activity_id: activePerkId,
          lang,
        }),
      })
      const data = await response.json().catch(() => ({}))
      if (!response.ok || !data.ok) {
        const key =
          data.error === 'unavailable'
            ? 'bookUnavailable'
            : data.error === 'invalid'
              ? 'bookInvalid'
              : 'bookError'
        setStatus({ type: 'error', text: t[key] })
        return
      }
      const resetId = resolveStayId(selectedId, stays)
      setForm({
        ...initial,
        accommodation_id: resetId != null ? String(resetId) : '',
      })
      setActivityIds([])
      setPerkId(null)
      setAvailability(null)
      setStatus({ type: 'success', text: t.bookSuccess })
    } catch {
      setStatus({ type: 'error', text: t.bookError })
    } finally {
      setSending(false)
    }
  }

  return (
    <section id="booking" className="section booking is-visible" aria-labelledby="booking-title">
      <ToastNotice notice={status} onClose={() => setStatus(null)} />
      <div className="section-heading">
        <p className="eyebrow">{t.bookEyebrow}</p>
        <h2 id="booking-title">{t.bookTitle}</h2>
        <p className="section-lead">{t.bookLead}</p>
      </div>

      <form className="booking-form" onSubmit={onSubmit} noValidate>
        <input
          type="text"
          name="website"
          className="honey"
          tabIndex={-1}
          autoComplete="off"
          aria-hidden="true"
          value={form.website}
          onChange={update('website')}
        />

        <div className="booking-grid">
          <label className="field">
            <span>{t.bookStay}</span>
            <select
              name="accommodation_id"
              value={form.accommodation_id}
              onChange={update('accommodation_id')}
              required
            >
              <option value={COMPLEX_ACC_ID}>{t.bookWholeComplex}</option>
              {stays.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </label>

          <label className="field">
            <span>{t.labelName}</span>
            <input
              name="name"
              required
              maxLength={120}
              value={form.name}
              onChange={update('name')}
              placeholder={t.phName}
            />
          </label>

          <label className="field">
            <span>{t.labelEmail}</span>
            <input
              type="email"
              name="email"
              required
              value={form.email}
              onChange={update('email')}
              placeholder={t.phEmail}
            />
          </label>

          <label className="field">
            <span>{t.bookPhone}</span>
            <input name="phone" value={form.phone} onChange={update('phone')} />
          </label>

          <label className="field">
            <span>{t.bookCheckIn}</span>
            <input
              type="date"
              name="check_in"
              required
              value={form.check_in}
              onChange={update('check_in')}
            />
          </label>

          <label className="field">
            <span>{t.bookCheckOut}</span>
            <input
              type="date"
              name="check_out"
              required
              value={form.check_out}
              onChange={update('check_out')}
            />
          </label>

          <label className="field">
            <span>{t.bookGuests}</span>
            <input
              type="number"
              min={1}
              max={20}
              name="guests"
              value={form.guests}
              onChange={update('guests')}
            />
          </label>
        </div>

        {perkEligible && (
          <fieldset className="booking-activities booking-activities--perk">
            <legend>{t.bookPerkTitle}</legend>
            <p className="booking-activities__lead">{t.bookPerkLead}</p>
            <div className="booking-activities__list" role="radiogroup" aria-label={t.bookPerkTitle}>
              {activities.map((activity) => {
                const checked = perkId === activity.id
                const included = perkIncludedLabel(activity, t)
                return (
                  <label
                    key={`perk-${activity.id}`}
                    className={`booking-activity${checked ? ' is-on' : ''}`}
                  >
                    <input
                      type="radio"
                      name="complimentary_activity"
                      checked={checked}
                      onChange={() => {
                        setPerkId(activity.id)
                        setActivityIds((prev) => prev.filter((x) => x !== activity.id))
                      }}
                    />
                    <span className="booking-activity__copy">
                      <strong>
                        {activity.name}
                        <span className="booking-activity__badge">{included}</span>
                      </strong>
                      {activity.description ? <small>{activity.description}</small> : null}
                      <span className="booking-activity__price">
                        {activityIsOnRequest(activity)
                          ? `${t.bookActivityOnRequest} → ${included}`
                          : `${activityPriceLabel(activity, lang, t)} → ${included}`}
                      </span>
                    </span>
                  </label>
                )
              })}
            </div>
          </fieldset>
        )}

        {activities.some((a) => a.id !== activePerkId) && (
          <fieldset className="booking-activities">
            <legend>{t.bookActivities}</legend>
            <p className="booking-activities__lead">{t.bookActivitiesLead}</p>
            <div className="booking-activities__list">
              {activities
                .filter((activity) => activity.id !== activePerkId)
                .map((activity) => {
                  const onRequest = activityIsOnRequest(activity)
                  const qty = activityQty(activity, guests, nights || 1)
                  const line = onRequest ? 0 : activity.price * qty
                  const checked = activityIds.includes(activity.id)
                  return (
                    <label
                      key={activity.id}
                      className={`booking-activity${checked ? ' is-on' : ''}`}
                    >
                      <input
                        type="checkbox"
                        checked={checked}
                        onChange={() => toggleActivity(activity.id)}
                      />
                      <span className="booking-activity__copy">
                        <strong>{activity.name}</strong>
                        {activity.description ? <small>{activity.description}</small> : null}
                        <span className="booking-activity__price">
                          {activityPriceLabel(activity, lang, t)}
                          {!onRequest && checked && qty > 1
                            ? ` → ${formatPrice(line, activity.currency, lang)}`
                            : ''}
                        </span>
                      </span>
                    </label>
                  )
                })}
            </div>
          </fieldset>
        )}

        <div className="booking-meta">
          {topPrice && (
            <p>
              {t.priceFrom}:{' '}
              <strong>
                {formatPrice(topPrice.price_per_night, topPrice.currency, lang)}
              </strong>{' '}
              / {t.priceNight}
            </p>
          )}
          <p className="booking-meta__note">{t.staySpecialEventsNote}</p>
          {stayEstimate != null && (
            <p>
              {t.priceEstimate.replace('{n}', String(nights))}:{' '}
              <strong>{formatPrice(stayEstimate, estimateCurrency, lang)}</strong>
            </p>
          )}
          {activitiesTotal > 0 && (
            <p>
              {t.bookActivitiesTotal}:{' '}
              <strong>
                {formatPrice(
                  activitiesTotal,
                  selectedPaidActivities[0]?.currency || estimateCurrency,
                  lang,
                )}
              </strong>
            </p>
          )}
          {stayEstimate != null && activitiesTotal > 0 && (
            <p>
              {t.bookEstimateTotal}:{' '}
              <strong>
                {formatPrice(stayEstimate + activitiesTotal, estimateCurrency, lang)}
              </strong>
            </p>
          )}
          {availability === true && (
            <p className="booking-avail is-ok">{t.calAvailable}</p>
          )}
          {availability === false && (
            <p className="booking-avail is-bad">{t.calUnavailable}</p>
          )}
        </div>

        <label className="field">
          <span>{t.labelMessage}</span>
          <textarea
            name="message"
            rows={4}
            value={form.message}
            onChange={update('message')}
            placeholder={t.phMessage}
          />
        </label>

        <button
          type="submit"
          className="btn btn-primary"
          disabled={sending || availability === false}
        >
          {sending ? t.sending : t.bookSubmit}
        </button>
      </form>
    </section>
  )
}
