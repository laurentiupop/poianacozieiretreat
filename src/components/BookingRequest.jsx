import { useEffect, useState } from 'react'
import { localeForLang } from '../i18n.js'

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
  const [status, setStatus] = useState(null)
  const [sending, setSending] = useState(false)
  const [availability, setAvailability] = useState(null)

  useEffect(() => {
    const nextId = selectedId || stays[0]?.id
    if (!nextId) return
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

  const selectedStay = stays.find((s) => String(s.id) === String(form.accommodation_id))
  const topPrice = selectedStay?.prices?.[0]
  const nights = nightsBetween(form.check_in, form.check_out)
  const estimate =
    topPrice && nights > 0 ? topPrice.price_per_night * nights : null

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
      `${import.meta.env.BASE_URL}api/availability.php?accommodation_id=${form.accommodation_id}&check_in=${form.check_in}&check_out=${form.check_out}`.replace(
        /\/{2,}/g,
        '/',
      )
    fetch(url, { signal: controller.signal })
      .then((r) => r.json())
      .then((data) => {
        if (data?.ok && typeof data.available === 'boolean') {
          setAvailability(data.available)
        } else {
          setAvailability(null)
        }
      })
      .catch(() => setAvailability(null))
    return () => controller.abort()
  }, [form.accommodation_id, form.check_in, form.check_out])

  function update(field) {
    return (event) => {
      const value = event.target.value
      setForm((prev) => ({ ...prev, [field]: value }))
      if (field === 'accommodation_id') onSelectStay?.(Number(value))
      if (field === 'check_in') {
        onDatesChange?.({ checkIn: value, checkOut: form.check_out })
      }
      if (field === 'check_out') {
        onDatesChange?.({ checkIn: form.check_in, checkOut: value })
      }
    }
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
          accommodation_id: Number(form.accommodation_id) || null,
          guests: Number(form.guests) || 2,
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
      setForm({
        ...initial,
        accommodation_id: String(selectedId || stays[0]?.id || ''),
      })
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

        {status && (
          <p className={`form-alert form-alert--${status.type}`} role="status">
            {status.text}
          </p>
        )}

        <div className="booking-grid">
          <label className="field">
            <span>{t.bookStay}</span>
            <select
              name="accommodation_id"
              value={form.accommodation_id}
              onChange={update('accommodation_id')}
              required
            >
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
          {estimate != null && (
            <p>
              {t.priceEstimate.replace('{n}', String(nights))}:{' '}
              <strong>{formatPrice(estimate, topPrice.currency, lang)}</strong>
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
