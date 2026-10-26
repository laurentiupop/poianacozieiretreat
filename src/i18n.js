export const CONTACT_EMAIL = 'contact@poianacozieiretreat.ro'

export const translations = {
  ro: {
    brand: 'Poiana Coziei Retreat',
    brandShort: 'Poiana.',
    welcomeBar: 'Bine ați venit la Poiana Coziei Retreat',
    status: 'În construcție',
    heroEyebrow: 'Refugiu în natură',
    heroTitle: 'Trăiește liniștea',
    heroSubtitle: 'Un loc de odihnă în inima naturii — site-ul nostru se pregătește.',
    ctaContact: 'Contactează-ne',
    ctaExplore: 'Află mai mult',
    navHome: 'Acasă',
    navAbout: 'Despre',
    navServices: 'Experiențe',
    navContact: 'Contact',
    aboutEyebrow: 'Despre noi',
    aboutTitle: 'Poiana Coziei Retreat',
    aboutLead: 'Un refugiu calm, aproape de natură',
    aboutBody:
      'Pregătim un spațiu de liniște unde oaspeții pot respira, se pot reconecta și se pot odihni departe de agitație. Reveniți curând pentru detalii despre cazare și experiențe.',
    servicesEyebrow: 'Ce urmează',
    servicesTitle: 'Experiențe',
    servicesLead: 'Lucruri pe care le pregătim pentru voi',
    service1Title: 'Natură',
    service1Body: 'Aer curat, peisaje de munte și momente de calm în poiană.',
    service2Title: 'Confort',
    service2Body: 'Spații gândite pentru odihnă, intimitate și simplitate.',
    service3Title: 'Gastronomie',
    service3Body: 'Arome locale și mese lente, când site-ul va fi gata.',
    service4Title: 'Wellness',
    service4Body: 'Ritmuri blânde pentru corp și minte, în mijlocul naturii.',
    contactEyebrow: 'Hai să vorbim',
    contactTitle: 'Contact',
    contactLead: 'Spune-ne cum te putem ajuta',
    getInTouch: 'Date de contact',
    sayHello: 'Trimite un mesaj',
    labelName: 'Nume',
    labelEmail: 'Email',
    labelMessage: 'Mesaj',
    phName: 'Numele tău',
    phEmail: 'email@exemplu.ro',
    phMessage: 'Mesajul tău…',
    submit: 'Trimite mesajul',
    sending: 'Se trimite…',
    formNote: 'Mesajele ajung la contact@poianacozieiretreat.ro',
    addressLabel: 'Locație',
    addressValue: 'Poiana Coziei, România',
    emailLabel: 'Email',
    webLabel: 'Web',
    webValue: 'poianacozieiretreat.ro',
    footerAbout:
      'Refugiu în natură. Site în construcție — rămâneți aproape.',
    footerLinks: 'Linkuri',
    footerCopy: '© 2026 Poiana Coziei Retreat. Toate drepturile rezervate.',
    metaDescription:
      'Poiana Coziei Retreat — un loc de liniște în natură. Site în construcție.',
    formSuccess: 'Mulțumim! Mesajul a fost trimis. Îți răspundem în curând.',
    formError:
      'Nu am putut trimite mesajul. Încearcă din nou sau scrie-ne direct pe email.',
    formInvalid: 'Te rugăm să completezi corect toate câmpurile.',
    menuOpen: 'Deschide meniul',
    menuClose: 'Închide meniul',
  },
  en: {
    brand: 'Poiana Coziei Retreat',
    brandShort: 'Poiana.',
    welcomeBar: 'Welcome to Poiana Coziei Retreat',
    status: 'Under construction',
    heroEyebrow: 'Nature retreat',
    heroTitle: 'Touch the quiet',
    heroSubtitle:
      'A place to rest in the heart of nature — our website is being prepared.',
    ctaContact: 'Contact us',
    ctaExplore: 'Learn more',
    navHome: 'Home',
    navAbout: 'About',
    navServices: 'Experiences',
    navContact: 'Contact',
    aboutEyebrow: 'About us',
    aboutTitle: 'Poiana Coziei Retreat',
    aboutLead: 'A calm refuge, close to nature',
    aboutBody:
      'We are preparing a quiet place where guests can breathe, reconnect, and rest away from the rush. Check back soon for stays and experiences.',
    servicesEyebrow: 'Coming next',
    servicesTitle: 'Experiences',
    servicesLead: 'What we are getting ready for you',
    service1Title: 'Nature',
    service1Body: 'Fresh air, mountain views, and quiet moments in the clearing.',
    service2Title: 'Comfort',
    service2Body: 'Spaces designed for rest, privacy, and simple living.',
    service3Title: 'Dining',
    service3Body: 'Local flavours and slow meals, once the site is ready.',
    service4Title: 'Wellness',
    service4Body: 'Gentle rhythms for body and mind, surrounded by nature.',
    contactEyebrow: 'Let’s talk',
    contactTitle: 'Contact',
    contactLead: 'Tell us how we can help',
    getInTouch: 'Get in touch',
    sayHello: 'Say hello',
    labelName: 'Name',
    labelEmail: 'Email',
    labelMessage: 'Message',
    phName: 'Your name',
    phEmail: 'email@example.com',
    phMessage: 'Your message…',
    submit: 'Send message',
    sending: 'Sending…',
    formNote: 'Messages go to contact@poianacozieiretreat.ro',
    addressLabel: 'Location',
    addressValue: 'Poiana Coziei, Romania',
    emailLabel: 'Email',
    webLabel: 'Web',
    webValue: 'poianacozieiretreat.ro',
    footerAbout:
      'A nature retreat. Website under construction — stay close.',
    footerLinks: 'Links',
    footerCopy: '© 2026 Poiana Coziei Retreat. All rights reserved.',
    metaDescription:
      'Poiana Coziei Retreat — a place of quiet in nature. Website under construction.',
    formSuccess: 'Thank you! Your message was sent. We will get back to you soon.',
    formError:
      'We could not send your message. Please try again or email us directly.',
    formInvalid: 'Please fill in all fields correctly.',
    menuOpen: 'Open menu',
    menuClose: 'Close menu',
  },
}

const STORAGE_KEY = 'pcr_lang'

export function getInitialLang() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY)
    if (saved === 'ro' || saved === 'en') return saved
  } catch {
    // ignore
  }
  return 'ro'
}

export function persistLang(lang) {
  try {
    localStorage.setItem(STORAGE_KEY, lang)
  } catch {
    // ignore
  }
}
