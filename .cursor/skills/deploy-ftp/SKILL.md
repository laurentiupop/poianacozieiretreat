---
name: deploy-ftp
description: >-
  Build the Poiana Coziei Retreat site, deploy dist/ to public_html via FTP/FTPS,
  then git commit and push with a short resume of changes. Use when the user asks
  to deploy, publish, upload via FTP, push the site live, or release to
  poianacozieiretreat.ro.
---

# Deploy via FTP + Git

## Credentials

- Read secrets from project root `configFTP` (gitignored).
- Never commit `configFTP` or print passwords in chat.
- Template: `configFTP.example`.

Expected keys:

```
FTP_HOST=ftp.poianacozieiretreat.ro
FTP_PORT=21
FTP_USER=...
FTP_PASS=...
FTP_REMOTE_DIR=public_html
FTP_SECURE=explicit
LOCAL_DIR=dist
```

## Workflow

Run in order:

### 1. Inspect changes (for the resume)

In parallel:

- `git status`
- `git diff` and `git diff --staged`
- `git log -5 --oneline`

Draft a short resume of what changed (features / fixes / deploy tooling). Do **not** include secrets.

### 2. Build + FTP deploy

1. Ensure `configFTP` exists (copy from `configFTP.example` if missing).
2. `npm run build`
3. `python3 scripts/deploy-ftp.py` (or `npm run deploy` which builds then uploads)
4. Confirm uploaded file count; optionally spot-check https://poianacozieiretreat.ro

Optional: `CONFIG_FTP=/path/to/configFTP python3 scripts/deploy-ftp.py`

### 3. Git commit

Only if there are changes to commit (skip empty commits).

1. Stage relevant files — **never** stage `configFTP`, `.env`, or other secrets.
2. Commit with a concise message (why, not file list). Use a HEREDOC:

```bash
git add -A
git reset configFTP 2>/dev/null || true
git commit -m "$(cat <<'EOF'
Short summary of why these changes exist.

EOF
)"
```

Follow the repo’s git safety rules: no `--no-verify`, no amend unless explicitly allowed, no force-push to main.

### 4. Git push

```bash
git push -u origin HEAD
```

Use full network / git credentials as required. If push fails, report the error; do not force-push unless the user asks.

### 5. Reply with a resume

After deploy + push, tell the user in a short resume:

- **Live:** FTP deploy result (ok / file count / URL)
- **Git:** branch, commit subject, pushed yes/no
- **Changed:** 3–6 bullets of what landed (UI, contact, i18n, deploy skill, etc.)

Example shape:

```
Deployed to public_html · pushed to origin/main

- …
- …
```

## Notes

- Target remote folder is `public_html`.
- Prefer explicit FTPS on port 21; script falls back to plain FTP if FTPS fails.
- Do not delete remote files unless the user explicitly asks for a mirror/clean deploy.
- `dist/` is build output and normally gitignored — deploy from the local build, do not commit `dist/` unless the project changes that policy.
