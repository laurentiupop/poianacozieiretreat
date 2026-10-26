import { useEffect, useState } from 'react'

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

export default function BookingRequest({ t, lang, stays }) {
  const [form, setForm] = useState(initial)
  const [status, setStatus] = useState(null)
  const [sending, setSending] = useState(false)

  useEffect(() => {
    setForm((prev) => ({
      ...prev,
      accommodation_id: prev.accommodation_id || String(stays[0]?.id ?? ''),
    }))
  }, [stays])

  function update(field) {
    return (event) => setForm((prev) => ({ ...prev, [field]: event.target.value }))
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
      setForm({ ...initial, accommodation_id: String(stays[0]?.id ?? '') })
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

        <button type="submit" className="btn btn-primary" disabled={sending}>
          {sending ? t.sending : t.bookSubmit}
        </button>
      </form>
    </section>
  )
}
