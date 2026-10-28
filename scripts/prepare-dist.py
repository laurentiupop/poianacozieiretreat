#!/usr/bin/env python3
"""Rename Vite index.html → app.html and copy env PHP/.htaccess gate files into dist/."""

from __future__ import annotations

import argparse
import shutil
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def copy_tree(src: Path, dst: Path, label: str) -> None:
    if not src.exists():
        return
    if dst.exists():
        shutil.rmtree(dst)
    shutil.copytree(src, dst)
    print(f"  + {label}")


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("env", choices=("test", "production"))
    args = parser.parse_args()

    dist = ROOT / "dist"
    if not dist.is_dir():
        raise SystemExit(f"Missing {dist} — run vite build first")

    html = dist / "index.html"
    app = dist / "app.html"
    if not html.is_file() and not app.is_file():
        raise SystemExit("dist/index.html (or app.html) not found")

    if html.is_file():
        if app.is_file():
            app.unlink()
        html.rename(app)

    src = ROOT / "deploy" / args.env
    if not src.is_dir():
        raise SystemExit(f"Missing gate templates: {src}")

    for item in src.iterdir():
        if item.is_file():
            shutil.copy2(item, dist / item.name)
            print(f"  + {item.name}")

    copy_tree(ROOT / "public" / "includes", dist / "includes", "includes/")
    copy_tree(ROOT / "public" / "admin", dist / "admin", "admin/")
    copy_tree(ROOT / "public" / "api", dist / "api", "api/")

    schema = ROOT / "scripts" / "schema.sql"
    if schema.is_file():
        shutil.copy2(schema, dist / "admin" / "schema.sql")
        print("  + admin/schema.sql")

    # Keep contact.php from public if present in Vite publicDir already
    contact = ROOT / "public" / "contact.php"
    if contact.is_file():
        shutil.copy2(contact, dist / "contact.php")

    # UI locales for runtime load + admin on-server translation
    locales_src = ROOT / "src" / "i18n" / "locales"
    locales_dst = dist / "i18n"
    if locales_src.is_dir():
        locales_dst.mkdir(parents=True, exist_ok=True)
        count = 0
        for path in sorted(locales_src.glob("*.json")):
            shutil.copy2(path, locales_dst / path.name)
            count += 1
        print(f"  + i18n/ ({count} locale files)")

    print(f"Prepared dist/ for {args.env} (SPA → app.html, entry → index.php, admin + api)")


if __name__ == "__main__":
    main()
