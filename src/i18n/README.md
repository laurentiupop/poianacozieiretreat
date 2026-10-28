# UI translations

Locale files live in `locales/` (`ro`, `en`, `it`, `hu`, `de`, `fr`, `zh`, `bg`, `el`, `sr`).

**Romanian (`ro.json`) is the source of truth for which keys exist.**  
English (`en.json`) is the preferred pivot when auto-translating.

## On the server (recommended for the retreat admin)

After deploy, open **Admin → Traduceri**:

- See how complete each language is
- **Completează traducerile lipsă pe server** — fills missing keys via MyMemory
- **Adaugă sau actualizează un text** — save RO (+ EN) and auto-translate the rest

The public site loads `/i18n/{lang}.json` at runtime (with the JS bundle as fallback), so server updates show up after a refresh — no rebuild required.

Deploy from this repo copies `src/i18n/locales` → `i18n/` on the host and may overwrite server-only edits. Pull those changes back into git when needed.

## Local rebuild (developers)

1. Edit `locales/ro.json` (and ideally `en.json`).
2. Run:

```bash
npm run i18n:rebuild
```

Or:

```bash
npm run i18n:sync
npm run i18n:translate
npm run i18n:audit
```

Pending keys are tracked in `pending.json` during local sync/translate.

## Notes

- Placeholders such as `{n}`, `{time}` are preserved during machine translation.
- Review auto-translated marketing copy for tone when you can.
- Photo alt / legacy keys may exist without a direct `t.key` usage — that is OK.
