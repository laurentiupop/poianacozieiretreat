#!/usr/bin/env python3
"""Generate config.mail.php (PHP return array) from gitignored configMail."""

from __future__ import annotations

import os
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def load_ini(path: Path) -> dict[str, str]:
    cfg: dict[str, str] = {}
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        cfg[key.strip()] = value.strip()
    return cfg


def php_escape(value: str) -> str:
    return value.replace("\\", "\\\\").replace("'", "\\'")


def main() -> None:
    src = Path(os.environ.get("CONFIG_MAIL", ROOT / "configMail"))
    if not src.is_file():
        raise SystemExit(f"Missing {src}. Copy configMail.example to configMail.")

    cfg = load_ini(src)
    out = ROOT / "config.mail.php"
    content = (
        "<?php\n"
        "declare(strict_types=1);\n"
        "// Auto-generated from configMail — DO NOT COMMIT\n"
        "return [\n"
        f"    'host' => '{php_escape(cfg.get('SMTP_HOST', 'mail.poianacozieiretreat.ro'))}',\n"
        f"    'port' => {(cfg.get('SMTP_PORT') or '465')},\n"
        f"    'secure' => '{php_escape(cfg.get('SMTP_SECURE', 'ssl'))}',\n"
        f"    'user' => '{php_escape(cfg.get('SMTP_USER', 'contact@poianacozieiretreat.ro'))}',\n"
        f"    'pass' => '{php_escape(cfg.get('SMTP_PASS', ''))}',\n"
        f"    'from' => '{php_escape(cfg.get('SMTP_FROM', 'contact@poianacozieiretreat.ro'))}',\n"
        f"    'from_name' => '{php_escape(cfg.get('SMTP_FROM_NAME', 'Poiana Coziei Retreat'))}',\n"
        "];\n"
    )
    out.write_text(content, encoding="utf-8")
    print(f"Wrote {out}")


if __name__ == "__main__":
    main()
