import { CONTACT_EMAIL, CONTACT_PHONE, CONTACT_PHONE_TEL } from '../i18n.js'

export default function TopBar({ lang, onLangChange, t }) {
  return (
    <div className="topbar">
      <p className="topbar-welcome">{t.welcomeBar}</p>
      <div className="topbar-meta">
        <a href={`tel:${CONTACT_PHONE_TEL}`}>{CONTACT_PHONE}</a>
        <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a>
        <div className="topbar-lang" role="group" aria-label="Language">
          <button
            type="button"
            className={lang === 'ro' ? 'is-active' : ''}
            aria-pressed={lang === 'ro'}
            onClick={() => onLangChange('ro')}
          >
            RO
          </button>
          <span aria-hidden="true">/</span>
          <button
            type="button"
            className={lang === 'en' ? 'is-active' : ''}
            aria-pressed={lang === 'en'}
            onClick={() => onLangChange('en')}
          >
            EN
          </button>
        </div>
      </div>
    </div>
  )
}
