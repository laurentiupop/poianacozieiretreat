#!/usr/bin/env python3
"""Rename Vite index.html → app.html and copy env PHP/.htaccess gate files into dist/."""

from __future__ import annotations

import argparse
import shutil
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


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

    print(f"Prepared dist/ for {args.env} (SPA → app.html, entry → index.php)")


if __name__ == "__main__":
    main()
