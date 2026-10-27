import { CONTACT_WHATSAPP } from '../i18n.js'

const WHATSAPP_ICON = `${import.meta.env.BASE_URL}media/social/whatsapp.svg`

export default function WhatsAppFloat({ t }) {
  const text = encodeURIComponent(t.whatsappPrefill || '')
  const href = `https://wa.me/${CONTACT_WHATSAPP}?text=${text}`

  return (
    <a
      className="whatsapp-float"
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      aria-label={t.whatsappLabel}
      title={t.whatsappLabel}
    >
      <img
        className="whatsapp-float__icon"
        src={WHATSAPP_ICON}
        alt=""
        width="28"
        height="28"
        aria-hidden="true"
        draggable="false"
      />
      <span className="whatsapp-float__label">{t.whatsappShort}</span>
    </a>
  )
}
