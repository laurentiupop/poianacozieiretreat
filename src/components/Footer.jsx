import { CONTACT_EMAIL, CONTACT_PHONES } from '../i18n.js'
import Logo from './Logo.jsx'
import SocialIcons from './SocialIcons.jsx'
import { SeasonalFooterDecor } from './SeasonalDecor.jsx'

export default function Footer({ t, theme = null }) {
  return (
    <footer className={`site-footer${theme ? ` site-footer--${theme}` : ''}`}>
      <SeasonalFooterDecor theme={theme} />
      <div className="footer-grid">
        <div className="footer-brand">
          <div className="footer-logo">
            <Logo className="logo-mark--footer" title={t.brand} />
            <span>{t.brandShort}</span>
          </div>
          <p>{t.footerAbout}</p>
          <SocialIcons t={t} />
        </div>

        <div>
          <h3>{t.footerLinks}</h3>
          <ul>
            <li>
              <a href="#stays">{t.navStay}</a>
            </li>
            <li>
              <a href="#services">{t.navServices}</a>
            </li>
            <li>
              <a href="#explore">{t.navExplore}</a>
            </li>
            <li>
              <a href="#contact">{t.navContact}</a>
            </li>
            <li>
              <a href="#location">{t.locationEyebrow}</a>
            </li>
          </ul>
        </div>

        <div>
          <h3>{t.contactTitle}</h3>
          <ul>
            <li>{t.addressValue}</li>
            {CONTACT_PHONES.map((phone) => (
              <li key={phone.tel}>
                <a href={`tel:${phone.tel}`}>{phone.display}</a>
              </li>
            ))}
            <li>
              <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a>
            </li>
          </ul>
        </div>
      </div>

      <p className="footer-copy">{t.footerCopy}</p>
    </footer>
  )
}
