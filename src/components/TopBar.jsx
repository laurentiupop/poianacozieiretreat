import { CONTACT_EMAIL, CONTACT_PHONES, LANGUAGES } from '../i18n.js'

export default function TopBar({ lang, onLangChange, t }) {
  return (
    <div className="topbar">
      <p className="topbar-welcome">{t.welcomeBar}</p>
      <div className="topbar-meta">
        {CONTACT_PHONES.map((phone) => (
          <a key={phone.tel} href={`tel:${phone.tel}`}>
            {phone.display}
          </a>
        ))}
        <a className="topbar-email" href={`mailto:${CONTACT_EMAIL}`}>
          {CONTACT_EMAIL}
        </a>
        <label className="topbar-lang">
          <span className="visually-hidden">Language</span>
          <select
            value={lang}
            aria-label="Language"
            onChange={(e) => onLangChange(e.target.value)}
          >
            {LANGUAGES.map((item) => (
              <option key={item.code} value={item.code}>
                {item.label}
              </option>
            ))}
          </select>
        </label>
      </div>
    </div>
  )
}
