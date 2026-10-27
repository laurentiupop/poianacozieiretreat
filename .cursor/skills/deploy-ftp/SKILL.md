---
name: deploy-ftp
description: >-
  Build and deploy Poiana Coziei Retreat via FTP/FTPS (default test → public_html/test,
  or production → public_html), then git commit/push with a change resume. Use when the
  user asks to deploy, deploy test, deploy production, publish, or release the site.
---

# Deploy via FTP + Git

## Targets

| User says | Command | Remote folder | How to open |
|-----------|---------|---------------|-------------|
| **deploy** / deploy test (default) | `npm run deploy` | `public_html/test` | https://poianacozieiretreat.ro/?test=true → `/test/?test=true` |
| **deploy production** / prod / live / main | `npm run deploy:production` | `public_html` | https://poianacozieiretreat.ro/ |

Default / principal deploy is **test**.

### Test access gate

- Test UI is **not** public at bare `/test/`.
- Open with `?test=true` (also `&test=true` on an existing query):
  - https://poianacozieiretreat.ro/?test=true
  - https://poianacozieiretreat.ro/test/?test=true
- Production `index.php` redirects `?test=true` to `/test/?test=true`.
- Test `index.php` requires `test=true` (sets a short cookie so the session can reload `/test/`).

## Credentials

- Read secrets from project root `configFTP` (gitignored).
- Never commit `configFTP` or print passwords in chat.
- Template: `configFTP.example`.

Expected keys (`configFTP`):

```
FTP_HOST=ftp.poianacozieiretreat.ro
FTP_PORT=21
FTP_USER=...
FTP_PASS=...
FTP_SECURE=explicit
LOCAL_DIR=dist
FTP_REMOTE_DIR_TEST=public_html/test
FTP_REMOTE_DIR_PRODUCTION=public_html
```

### Database config

- Local secrets: gitignored `configDB` (template `configDB.example`).
- Never commit `configDB` / `config.db.php` or print DB passwords.
- Deploy uploads generated `config.db.php` to the **FTP account root** (outside `public_html`).
- PHP: `require` / `pcr_db()` from `includes/db.php`.

### Mail / SMTP config

- Local secrets: gitignored `configMail` (template `configMail.example`).
- Never commit `configMail` / `config.mail.php` or print SMTP passwords.
- Deploy uploads generated `config.mail.php` to the **FTP account root** (outside `public_html`).
- PHP: `pcr_send_mail()` / SMTP in `includes/mail.php` (SSL port 465 → `mail.poianacozieiretreat.ro`).

## Workflow

Run in order:

### 1. Inspect changes (for the resume)

In parallel:

- `git status`
- `git diff` and `git diff --staged`
- `git log -5 --oneline`

Draft a short resume of what changed. Do **not** include secrets.

### 2. Build + FTP deploy

1. Ensure `configFTP` exists.
2. Choose target:
   - Default / test: `npm run deploy`  
     (= `build:test` with `/test/` base + PHP gate + upload to `public_html/test`)
   - Production: `npm run deploy:production`  
     (= `build:production` with `/` base + redirect gate + upload to `public_html`)
3. Confirm uploaded file count; spot-check the matching URL.

Manual: `python3 scripts/deploy-ftp.py test|production` after the matching `build:*`.

### 3. Git commit

Only if there are changes to commit (skip empty commits).

1. Stage relevant files — **never** stage `configFTP`, `.env`, or other secrets.
2. Commit with a concise message (why). Use a HEREDOC:

```bash
git add -A
git reset configFTP 2>/dev/null || true
git commit -m "$(cat <<'EOF'
Short summary of why these changes exist.

EOF
)"
```

Follow git safety rules: no `--no-verify`, no amend unless allowed, no force-push to main.

### 4. Git push

```bash
git push -u origin HEAD
```

### 5. Reply with a resume

- **Target:** test or production
- **Live:** FTP result + how to open (include `?test=true` for test)
- **Git:** branch, commit, pushed yes/no
- **Changed:** 3–6 bullets

## Notes

- Vite `base` must match the folder (`/test/` vs `/`) so assets and `contact.php` resolve.
- Build runs `scripts/prepare-dist.py` so SPA is `app.html` and entry is `index.php`.
- Prefer explicit FTPS on port 21; script falls back to plain FTP if FTPS fails.
- Do not delete remote files unless the user asks for a clean/mirror deploy.
- Do not commit `dist/` (gitignored).
