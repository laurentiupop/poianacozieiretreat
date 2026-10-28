#!/usr/bin/env python3
"""
Poiana Coziei Retreat — UI translation sync & rebuild engine.

Workflow
--------
1. Add / edit strings in src/i18n/locales/ro.json (source of truth for keys).
2. Preferably also set English in src/i18n/locales/en.json (best pivot for MT).
3. npm run i18n:sync      → align all locale files; mark missing keys as pending
4. npm run i18n:translate → fill pending keys for every language via MyMemory
5. npm run i18n:rebuild   → sync + translate in one step
6. npm run i18n:audit     → report code keys vs locales (no writes)

Placeholders like {n}, {time}, {{guest_name}} are preserved.
"""

from __future__ import annotations

import argparse
import json
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
LOCALES_DIR = ROOT / "src" / "i18n" / "locales"
PENDING_PATH = ROOT / "src" / "i18n" / "pending.json"
SRC_DIR = ROOT / "src"

BASE_LANG = "ro"
PIVOT_LANG = "en"
LANGS = ["ro", "en", "it", "hu", "de", "fr", "zh", "bg", "el", "sr"]

# MyMemory lang codes (zh → zh-CN works as zh)
MYMEMORY_LANG = {
    "ro": "ro",
    "en": "en",
    "it": "it",
    "hu": "hu",
    "de": "de",
    "fr": "fr",
    "zh": "zh-CN",
    "bg": "bg",
    "el": "el",
    "sr": "sr-Latn",
}

PLACEHOLDER_RE = re.compile(r"(\{\{[a-zA-Z0-9_]+\}\}|\{[a-zA-Z0-9_]+\})")
KEY_FROM_CODE_RE = re.compile(r"\bt\.([A-Za-z_][A-Za-z0-9_]*)")
KEY_BRACKET_RE = re.compile(r"t\[['\"]([A-Za-z_][A-Za-z0-9_]*)['\"]\]")

# Keys that are valid identifiers in JS but not translation keys
CODE_KEY_IGNORE = {"identifier", "prototype", "constructor", "length", "name", "map", "filter"}


def load_json(path: Path) -> dict:
    return json.loads(path.read_text(encoding="utf-8"))


def save_json(path: Path, data: dict) -> None:
    path.write_text(
        json.dumps(data, ensure_ascii=False, indent=2) + "\n",
        encoding="utf-8",
    )


def locale_path(lang: str) -> Path:
    return LOCALES_DIR / f"{lang}.json"


def load_pending() -> dict[str, list[str]]:
    if not PENDING_PATH.is_file():
        return {lang: [] for lang in LANGS if lang != BASE_LANG}
    raw = load_json(PENDING_PATH)
    out: dict[str, list[str]] = {}
    for lang in LANGS:
        if lang == BASE_LANG:
            continue
        keys = raw.get(lang, [])
        out[lang] = sorted(set(keys)) if isinstance(keys, list) else []
    return out


def save_pending(pending: dict[str, list[str]]) -> None:
    cleaned = {
        lang: sorted(set(keys))
        for lang, keys in pending.items()
        if lang != BASE_LANG and keys
    }
    if cleaned:
        save_json(PENDING_PATH, cleaned)
    elif PENDING_PATH.is_file():
        PENDING_PATH.unlink()


def ordered_like(base: dict, data: dict) -> dict:
    """Keep base key order; append any extras at the end."""
    out = {k: data[k] for k in base if k in data}
    for k, v in data.items():
        if k not in out:
            out[k] = v
    return out


def collect_code_keys() -> set[str]:
    keys: set[str] = set()
    for path in SRC_DIR.rglob("*"):
        if path.suffix not in {".js", ".jsx", ".ts", ".tsx"}:
            continue
        if "i18n/locales" in path.as_posix():
            continue
        text = path.read_text(encoding="utf-8", errors="ignore")
        for rx in (KEY_FROM_CODE_RE, KEY_BRACKET_RE):
            for m in rx.finditer(text):
                key = m.group(1)
                if key not in CODE_KEY_IGNORE:
                    keys.add(key)
    return keys


def protect_placeholders(text: str) -> tuple[str, list[str]]:
    found: list[str] = []

    def repl(m: re.Match[str]) -> str:
        found.append(m.group(0))
        return f"⟦{len(found) - 1}⟧"

    return PLACEHOLDER_RE.sub(repl, text), found


def restore_placeholders(text: str, found: list[str]) -> str:
    out = text
    for i, token in enumerate(found):
        for needle in (f"⟦{i}⟧", f"[[{i}]]", f"[{i}]"):
            out = out.replace(needle, token)
    return out


def mymemory_translate(text: str, source: str, target: str, retries: int = 3) -> str:
    if not text.strip():
        return text
    if source == target:
        return text

    protected, placeholders = protect_placeholders(text)
    src = MYMEMORY_LANG.get(source, source)
    tgt = MYMEMORY_LANG.get(target, target)
    params = urllib.parse.urlencode(
        {"q": protected, "langpair": f"{src}|{tgt}", "de": "contact@poianacozieiretreat.ro"}
    )
    url = f"https://api.mymemory.translated.net/get?{params}"

    last_err: Exception | None = None
    for attempt in range(retries):
        try:
            with urllib.request.urlopen(url, timeout=30) as resp:
                payload = json.loads(resp.read().decode("utf-8"))
            translated = (
                payload.get("responseData", {}).get("translatedText")
                or protected
            )
            # MyMemory sometimes returns the QUERY string on failure
            if translated.upper().startswith("MYMEMORY WARNING"):
                raise RuntimeException(translated)
            return restore_placeholders(translated, placeholders)
        except Exception as exc:  # noqa: BLE001 — network/MT soft-fail per string
            last_err = exc
            time.sleep(1.2 * (attempt + 1))
    raise RuntimeError(f"Translate failed ({source}->{target}): {last_err}")


# Alias for older naming slip in except path
RuntimeException = RuntimeError


def cmd_audit(_: argparse.Namespace) -> int:
    base = load_json(locale_path(BASE_LANG))
    code_keys = collect_code_keys()
    missing_in_base = sorted(code_keys - set(base))
    unused = sorted(set(base) - code_keys)

    print(f"Base ({BASE_LANG}): {len(base)} keys")
    print(f"Used in src/ (t.key): {len(code_keys)}")
    print(f"Used but missing in {BASE_LANG}.json: {len(missing_in_base)}")
    for k in missing_in_base[:40]:
        print(f"  - {k}")
    if len(missing_in_base) > 40:
        print(f"  … +{len(missing_in_base) - 40} more")

    print(f"Defined but not referenced as t.key: {len(unused)} (ok for photo alts / legacy)")

    print("\nLocale parity vs base:")
    worst = 0
    for lang in LANGS:
        data = load_json(locale_path(lang))
        miss = sorted(set(base) - set(data))
        extra = sorted(set(data) - set(base))
        worst = max(worst, len(miss))
        print(f"  {lang}: {len(data)} keys | missing={len(miss)} extra={len(extra)}")

    pending = load_pending()
    pending_n = sum(len(v) for v in pending.values())
    print(f"\nPending translations: {pending_n}")
    for lang, keys in pending.items():
        if keys:
            print(f"  {lang}: {len(keys)}")

    return 1 if missing_in_base or worst else 0


def cmd_sync(args: argparse.Namespace) -> int:
    base = load_json(locale_path(BASE_LANG))
    pivot = load_json(locale_path(PIVOT_LANG)) if locale_path(PIVOT_LANG).is_file() else {}
    pending = load_pending()

    if args.from_code:
        code_keys = collect_code_keys()
        added = []
        for key in sorted(code_keys - set(base)):
            # Stub from pivot or key name — must be filled manually in ro/en ideally
            stub = pivot.get(key) or key
            base[key] = stub
            if key not in pivot:
                pivot[key] = stub
            added.append(key)
            for lang in LANGS:
                if lang in (BASE_LANG, PIVOT_LANG):
                    continue
                pending.setdefault(lang, [])
                if key not in pending[lang]:
                    pending[lang].append(key)
        if added:
            print(f"Added {len(added)} keys from code into {BASE_LANG}/{PIVOT_LANG}:")
            for k in added:
                print(f"  + {k}")
            save_json(locale_path(BASE_LANG), base)
            save_json(locale_path(PIVOT_LANG), ordered_like(base, {**pivot, **{k: pivot.get(k, base[k]) for k in base}}))
        else:
            print("No missing code keys to add.")

    # Re-read after possible writes
    base = load_json(locale_path(BASE_LANG))
    pivot = load_json(locale_path(PIVOT_LANG))

    # Keep EN ordered like RO
    en_out = ordered_like(base, {k: pivot.get(k, base[k]) for k in base})
    # If EN was missing keys, mark them pending for en only when copied from RO identical?
    for k in base:
        if k not in pivot:
            pending.setdefault(PIVOT_LANG, [])
            if k not in pending[PIVOT_LANG]:
                pending[PIVOT_LANG].append(k)
            print(f"  en missing → filled from ro: {k}")
    save_json(locale_path(PIVOT_LANG), en_out)
    pivot = en_out

    for lang in LANGS:
        if lang in (BASE_LANG,):
            continue
        path = locale_path(lang)
        data = load_json(path) if path.is_file() else {}
        changed = 0
        for key, ro_val in base.items():
            if key in data and str(data[key]).strip() != "":
                continue
            fill = pivot.get(key, ro_val)
            data[key] = fill
            pending.setdefault(lang, [])
            if key not in pending[lang]:
                pending[lang].append(key)
            changed += 1
        data = ordered_like(base, data)
        if args.prune:
            extras = [k for k in list(data) if k not in base]
            for k in extras:
                del data[k]
            if extras:
                print(f"  {lang}: pruned {len(extras)} extra keys")
        save_json(path, data)
        if changed:
            print(f"  {lang}: added {changed} missing keys (queued for translate)")

    save_pending(pending)
    pending_n = sum(len(v) for v in load_pending().values())
    print(f"Sync done. Pending translations: {pending_n}")
    print(f"Pending file: {PENDING_PATH.relative_to(ROOT) if PENDING_PATH.is_file() else '(none)'}")
    return 0


def cmd_translate(args: argparse.Namespace) -> int:
    pending = load_pending()
    if args.all_missing:
        # Re-queue any key still equal to English in non-en locales AND present in a fresh sync sense —
        # only keys listed with --keys or currently pending unless --force-en-clones
        pass

    if args.keys:
        wanted = {k.strip() for k in args.keys.split(",") if k.strip()}
        for lang in LANGS:
            if lang == BASE_LANG:
                continue
            if args.lang and lang != args.lang:
                continue
            pending.setdefault(lang, [])
            for k in wanted:
                if k not in pending[lang]:
                    pending[lang].append(k)

    pending_n = sum(len(v) for v in pending.values())
    if pending_n == 0:
        print("Nothing pending. Run i18n:sync after adding keys to ro.json, or pass --keys=a,b,c")
        return 0

    base = load_json(locale_path(BASE_LANG))
    pivot = load_json(locale_path(PIVOT_LANG))
    print(f"Translating {pending_n} pending slot(s)…")

    errors = 0
    for lang, keys in sorted(pending.items()):
        if not keys:
            continue
        if args.lang and lang != args.lang:
            continue
        data = load_json(locale_path(lang))
        done: list[str] = []
        for i, key in enumerate(keys, 1):
            if key not in base:
                print(f"  skip {lang}.{key} (not in base)")
                done.append(key)
                continue
            source_lang = PIVOT_LANG if pivot.get(key) else BASE_LANG
            source_text = pivot.get(key) or base[key]
            if lang == source_lang:
                data[key] = source_text
                done.append(key)
                continue
            try:
                translated = mymemory_translate(str(source_text), source_lang, lang)
                data[key] = translated
                done.append(key)
                print(f"  [{lang}] {i}/{len(keys)} {key}")
                time.sleep(0.35)  # be kind to free API
            except Exception as exc:  # noqa: BLE001
                errors += 1
                print(f"  FAIL [{lang}] {key}: {exc}", file=sys.stderr)
        data = ordered_like(base, data)
        save_json(locale_path(lang), data)
        pending[lang] = [k for k in keys if k not in done]

    save_pending(pending)
    left = sum(len(v) for v in load_pending().values())
    print(f"Translate done. Remaining pending: {left}. Errors: {errors}")
    return 1 if errors else 0


def cmd_rebuild(args: argparse.Namespace) -> int:
    rc = cmd_sync(args)
    if rc != 0:
        return rc
    return cmd_translate(args)


def main() -> int:
    parser = argparse.ArgumentParser(description="PCR i18n sync / translate engine")
    sub = parser.add_subparsers(dest="cmd", required=True)

    p_audit = sub.add_parser("audit", help="Report missing keys / parity (read-only)")
    p_audit.set_defaults(func=cmd_audit)

    p_sync = sub.add_parser("sync", help="Align locale keys with ro.json; queue missing for translate")
    p_sync.add_argument(
        "--from-code",
        action="store_true",
        help="Also add t.key usages found in src/ into ro/en if missing",
    )
    p_sync.add_argument(
        "--prune",
        action="store_true",
        help="Remove keys from locales that are not in ro.json",
    )
    p_sync.set_defaults(func=cmd_sync)

    p_tr = sub.add_parser("translate", help="Fill pending keys via MyMemory (needs network)")
    p_tr.add_argument("--lang", help="Only this language code (e.g. it)")
    p_tr.add_argument("--keys", help="Comma-separated keys to (re)translate")
    p_tr.add_argument("--all-missing", action="store_true", help="Reserved")
    p_tr.set_defaults(func=cmd_translate)

    p_rebuild = sub.add_parser("rebuild", help="sync + translate")
    p_rebuild.add_argument("--from-code", action="store_true")
    p_rebuild.add_argument("--prune", action="store_true")
    p_rebuild.add_argument("--lang", help="Only this language when translating")
    p_rebuild.add_argument("--keys", help="Comma-separated keys to (re)translate")
    p_rebuild.add_argument("--all-missing", action="store_true")
    p_rebuild.set_defaults(func=cmd_rebuild)

    args = parser.parse_args()
    return int(args.func(args) or 0)


if __name__ == "__main__":
    raise SystemExit(main())
