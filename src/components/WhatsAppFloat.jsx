import { CONTACT_WHATSAPP } from '../i18n.js'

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
      <svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true">
        <path
          fill="currentColor"
          d="M19.11 17.45c-.28-.14-1.64-.81-1.9-.9-.25-.1-.44-.14-.62.14-.18.28-.71.9-.87 1.08-.16.18-.32.2-.6.07-.28-.14-1.17-.43-2.23-1.37-.82-.73-1.38-1.64-1.54-1.92-.16-.28-.02-.43.12-.57.12-.12.28-.32.42-.48.14-.16.18-.28.28-.46.1-.18.05-.35-.02-.49-.07-.14-.62-1.5-.85-2.05-.22-.53-.45-.46-.62-.47h-.53c-.18 0-.48.07-.73.35-.25.28-.96.94-.96 2.3s.98 2.67 1.12 2.85c.14.18 1.93 2.95 4.68 4.14 1.74.75 2.42.82 3.29.69.5-.08 1.64-.67 1.87-1.32.23-.65.23-1.2.16-1.32-.07-.11-.25-.18-.53-.32zM16.02 4C9.39 4 4 9.37 4 15.98c0 2.11.55 4.17 1.6 5.98L4 28l6.2-1.63A11.94 11.94 0 0 0 16.02 28C22.65 28 28 22.63 28 16.02 28 9.37 22.65 4 16.02 4zm0 21.82c-1.92 0-3.8-.51-5.44-1.48l-.39-.23-3.68.96.98-3.58-.25-.37a9.8 9.8 0 0 1-1.5-5.22c0-5.42 4.42-9.83 9.86-9.83 5.43 0 9.85 4.41 9.85 9.83 0 5.43-4.42 9.84-9.85 9.84z"
        />
      </svg>
      <span className="whatsapp-float__label">{t.whatsappShort}</span>
    </a>
  )
}
