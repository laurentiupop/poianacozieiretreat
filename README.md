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

## Database

Secrets live in gitignored `configDB` (see `configDB.example`).

```bash
python3 scripts/generate-db-config-php.py   # writes local config.db.php (gitignored)
```

PHP helper: `public/includes/db.php` → `pcr_db()`. On deploy, `config.db.php` is uploaded to the FTP account root (outside `public_html`).

## Admin (`/admin`)

After deploy, one-time install (creates tables + admin user from `configDB`):

`/admin/install.php?token=INSTALL_TOKEN`  
(test: `/test/admin/install.php?token=…`)

Then login at `/admin/login.php` (or `/test/admin/login.php`).

Admin modules: **Prețuri**, **Calendar**, **Cereri** de rezervare. Public booking form posts to `api/reservations.php`.
