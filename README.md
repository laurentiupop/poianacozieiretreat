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

## Deploy (FTP → public_html)

Credentials live in gitignored `configFTP` (see `configFTP.example`).

```bash
npm run deploy
```

Or: `npm run build && python3 scripts/deploy-ftp.py`

Agent skill: `.cursor/skills/deploy-ftp/SKILL.md` (FTP deploy + git commit/push + change resume)
