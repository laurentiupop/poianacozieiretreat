# UI translations

Locale files live in `locales/` (`ro`, `en`, `it`, `hu`, `de`, `fr`, `zh`, `bg`, `el`, `sr`).

**Romanian (`ro.json`) is the source of truth for which keys exist.**  
English (`en.json`) is the preferred pivot when auto-translating.

## When you add new text on the site

1. Add the key + Romanian text in `locales/ro.json`.
2. Add the English text in `locales/en.json` (recommended).
3. Rebuild the other languages:

```bash
npm run i18n:rebuild
```

Or step by step:

```bash
npm run i18n:sync        # copy missing keys into all locales + queue them
npm run i18n:translate   # fill the queue (MyMemory free API, needs network)
npm run i18n:audit       # check code vs locales (no writes)
```

Pending keys are tracked in `pending.json` (created by sync, cleared as translate succeeds).

## Notes

- Placeholders such as `{n}`, `{time}` are preserved during machine translation.
- Review auto-translated strings for tone (especially cabin marketing copy).
- Photo alt keys and some legacy keys may exist without a direct `t.key` usage — that is OK.
- Do not commit secrets; this engine only touches locale JSON files.
