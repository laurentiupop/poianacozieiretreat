#!/usr/bin/env python3
"""Generate config.db.php (PHP return array) from gitignored configDB."""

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
    src = Path(os.environ.get("CONFIG_DB", ROOT / "configDB"))
    if not src.is_file():
        raise SystemExit(f"Missing {src}. Copy configDB.example to configDB.")

    cfg = load_ini(src)
    out = ROOT / "config.db.php"
    content = (
        "<?php\n"
        "declare(strict_types=1);\n"
        "// Auto-generated from configDB — DO NOT COMMIT\n"
        "return [\n"
        f"    'host' => '{php_escape(cfg.get('DB_HOST', 'localhost'))}',\n"
        f"    'name' => '{php_escape(cfg.get('DB_NAME', ''))}',\n"
        f"    'user' => '{php_escape(cfg.get('DB_USER', ''))}',\n"
        f"    'pass' => '{php_escape(cfg.get('DB_PASS', ''))}',\n"
        f"    'charset' => '{php_escape(cfg.get('DB_CHARSET', 'utf8mb4'))}',\n"
        f"    'socket' => '{php_escape(cfg.get('DB_SOCKET', ''))}',\n"
        f"    'admin_user' => '{php_escape(cfg.get('ADMIN_USER', 'admin'))}',\n"
        f"    'admin_pass' => '{php_escape(cfg.get('ADMIN_PASS', ''))}',\n"
        f"    'install_token' => '{php_escape(cfg.get('INSTALL_TOKEN', ''))}',\n"
        "];\n"
    )
    out.write_text(content, encoding="utf-8")
    print(f"Wrote {out}")


if __name__ == "__main__":
    main()
