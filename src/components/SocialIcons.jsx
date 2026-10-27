import {
  SOCIAL_FACEBOOK,
  SOCIAL_INSTAGRAM,
  SOCIAL_TIKTOK,
} from '../i18n.js'
import { FACEBOOK_PATH, INSTAGRAM_PATH } from '../data/socialIconPaths.js'

/** Facebook & Instagram from konsav/social-icons; TikTok matched to same circular frame. */
function FacebookIcon() {
  return (
    <svg viewBox="0 0 44 44" fill="none" aria-hidden="true">
      <circle cx="22" cy="22" r="20" stroke="currentColor" strokeWidth="2" />
      <path fill="currentColor" d={FACEBOOK_PATH} />
    </svg>
  )
}

function InstagramIcon() {
  return (
    <svg viewBox="0 0 44 44" fill="none" aria-hidden="true">
      <circle cx="22" cy="22" r="20" stroke="currentColor" strokeWidth="2" />
      <path fill="currentColor" d={INSTAGRAM_PATH} />
    </svg>
  )
}

function TikTokIcon() {
  return (
    <svg viewBox="0 0 44 44" fill="none" aria-hidden="true">
      <circle cx="22" cy="22" r="20" stroke="currentColor" strokeWidth="2" />
      <path
        fill="currentColor"
        d="M27.6 15.2c.9 1.1 2.1 1.9 3.5 2.2v3.1c-1.5-.05-2.9-.5-4.1-1.25v7.55c0 3.7-3 6.7-6.7 6.7S13.6 30.5 13.6 26.8c0-3.65 2.9-6.65 6.55-6.7v3.25c-1.85.05-3.35 1.55-3.35 3.4 0 1.9 1.55 3.45 3.45 3.45s3.45-1.55 3.45-3.45V12.5h3.2c.1.95.4 1.85.9 2.7z"
      />
    </svg>
  )
}

const LINKS = [
  { key: 'facebook', href: SOCIAL_FACEBOOK, labelKey: 'socialFacebook', Icon: FacebookIcon },
  { key: 'instagram', href: SOCIAL_INSTAGRAM, labelKey: 'socialInstagram', Icon: InstagramIcon },
  { key: 'tiktok', href: SOCIAL_TIKTOK, labelKey: 'socialTiktok', Icon: TikTokIcon },
]

export default function SocialIcons({ t }) {
  return (
    <div className="footer-social">
      <h3>{t.footerSocial}</h3>
      <ul className="footer-social__list">
        {LINKS.map(({ key, href, labelKey, Icon }) => (
          <li key={key}>
            <a
              href={href}
              target="_blank"
              rel="noopener noreferrer"
              aria-label={t[labelKey]}
              title={t[labelKey]}
            >
              <Icon />
            </a>
          </li>
        ))}
      </ul>
    </div>
  )
}
