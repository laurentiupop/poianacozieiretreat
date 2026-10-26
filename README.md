# Poiana Coziei Retreat

Site bilingv (RO / EN) inspirat de stilul hospitality (Himara-like): hero full-bleed, secțiuni About / Experiences, contact pe două coloane.

- **React + Vite** — UI, animații, i18n
- **PHP** — `public/contact.php` → `contact@poianacozieiretreat.ro`

## Dezvoltare

```bash
npm install
npm run dev:php    # API pe :8081
npm run dev        # React pe :5173
```

## Build

```bash
npm run build
```

## Deploy (FTP)

Credentials live in gitignored `configFTP` (see `configFTP.example`).

| Command | Target | URL |
|---------|--------|-----|
| `npm run deploy` | **test** (default) → `public_html/test` | https://poianacozieiretreat.ro/?test=true |
| `npm run deploy:production` | production → `public_html` | https://poianacozieiretreat.ro/ |

Test site is gated: open only with `?test=true` (root redirects to `/test/?test=true`). Bare `/test/` redirects home.

Agent skill: `.cursor/skills/deploy-ftp/SKILL.md` (FTP + git commit/push + resume)
