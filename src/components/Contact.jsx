import { useState } from 'react'
import { CONTACT_EMAIL, CONTACT_PHONES } from '../i18n.js'
import { GOOGLE_PLACE } from '../data/location.js'
import { useInView } from '../hooks/useInView.js'
import ToastNotice from './ToastNotice.jsx'

const initial = { name: '', email: '', message: '', website: '' }

export default function Contact({ lang, t }) {
  const [form, setForm] = useState(initial)
  const [status, setStatus] = useState(null)
  const [sending, setSending] = useState(false)
  const [ref, visible] = useInView({ threshold: 0.15 })

  function update(field) {
    return (event) => setForm((prev) => ({ ...prev, [field]: event.target.value }))
  }

  async function onSubmit(event) {
    event.preventDefault()
    setStatus(null)
    setSending(true)

    try {
      const contactUrl = `${import.meta.env.BASE_URL}contact.php`.replace(/\/{2,}/g, '/')
      const response = await fetch(contactUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...form, lang }),
      })
      const data = await response.json().catch(() => ({}))

      if (!response.ok || !data.ok) {
        const key = data.error === 'invalid' ? 'formInvalid' : 'formError'
        setStatus({ type: 'error', text: t[key] })
        return
      }

      setForm(initial)
      setStatus({ type: 'success', text: t.formSuccess })
    } catch {
      setStatus({ type: 'error', text: t.formError })
    } finally {
      setSending(false)
    }
  }

  return (
    <section
      id="contact"
      ref={ref}
      className={`section contact${visible ? ' is-visible' : ''}`}
      aria-labelledby="contact-title"
    >
      <ToastNotice notice={status} onClose={() => setStatus(null)} />
      <div className="contact-info">
        <p className="eyebrow">{t.contactEyebrow}</p>
        <h2 id="contact-title">{t.getInTouch}</h2>
        <p className="section-lead">{t.contactLead}</p>

        <ul className="contact-list">
          <li>
            <span className="contact-icon" aria-hidden="true">
              ⌖
            </span>
            <div>
              <strong>{t.addressLabel}</strong>
              <a href={GOOGLE_PLACE.mapsUrl} target="_blank" rel="noopener noreferrer">
                {t.addressValue}
              </a>
            </div>
          </li>
          <li>
            <span className="contact-icon" aria-hidden="true">
              ☎
            </span>
            <div>
              <strong>{t.phoneLabel}</strong>
              <span className="contact-phones">
                {CONTACT_PHONES.map((phone, index) => (
                  <span key={phone.tel}>
                    {index > 0 ? ' · ' : ''}
                    <a href={`tel:${phone.tel}`}>{phone.display}</a>
                  </span>
                ))}
              </span>
            </div>
          </li>
          <li>
            <span className="contact-icon" aria-hidden="true">
              ✉
            </span>
            <div>
              <strong>{t.emailLabel}</strong>
              <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a>
            </div>
          </li>
          <li>
            <span className="contact-icon" aria-hidden="true">
              ⌂
            </span>
            <div>
              <strong>{t.webLabel}</strong>
              <span>{t.webValue}</span>
            </div>
          </li>
        </ul>
      </div>

      <div className="contact-panel">
        <p className="eyebrow">{t.sayHello}</p>
        <h3>{t.contactTitle}</h3>

        <form className="contact-form" onSubmit={onSubmit} noValidate>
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

          <label className="field">
            <span>{t.labelName}</span>
            <input
              name="name"
              type="text"
              required
              maxLength={120}
              autoComplete="name"
              placeholder={t.phName}
              value={form.name}
              onChange={update('name')}
            />
          </label>

          <label className="field">
            <span>{t.labelEmail}</span>
            <input
              name="email"
              type="email"
              required
              maxLength={180}
              autoComplete="email"
              placeholder={t.phEmail}
              value={form.email}
              onChange={update('email')}
            />
          </label>

          <label className="field">
            <span>{t.labelMessage}</span>
            <textarea
              name="message"
              rows={5}
              required
              maxLength={5000}
              placeholder={t.phMessage}
              value={form.message}
              onChange={update('message')}
            />
          </label>

          <button type="submit" className="btn btn-accent" disabled={sending}>
            {sending ? t.sending : t.submit}
          </button>
          <p className="form-note">{t.formNote}</p>
        </form>
      </div>
    </section>
  )
}
