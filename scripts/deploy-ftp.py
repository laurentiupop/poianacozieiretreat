#!/usr/bin/env python3
"""Upload LOCAL_DIR to FTP test or production folder using configFTP."""

from __future__ import annotations

import argparse
import os
import ssl
import subprocess
from ftplib import FTP, FTP_TLS, error_perm
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1]

ENV_ALIASES = {
    "test": "test",
    "testing": "test",
    "staging": "test",
    "production": "production",
    "prod": "production",
    "main": "production",
    "live": "production",
}


def load_config(path: Path) -> dict[str, str]:
    if not path.is_file():
        raise SystemExit(
            f"Missing config: {path}\nCopy configFTP.example to configFTP and fill credentials."
        )

    cfg: dict[str, str] = {}
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        cfg[key.strip()] = value.strip()
    return cfg


def resolve_remote_dir(cfg: dict[str, str], env: str) -> str:
    if env == "test":
        remote = cfg.get("FTP_REMOTE_DIR_TEST") or cfg.get("FTP_REMOTE_DIR", "public_html/test")
    else:
        remote = cfg.get("FTP_REMOTE_DIR_PRODUCTION") or cfg.get(
            "FTP_REMOTE_DIR", "public_html"
        )
    return remote.strip("/") or ("public_html/test" if env == "test" else "public_html")


def cwd_root(ftp: FTP) -> None:
    ftp.cwd("/")


def ensure_cwd(ftp: FTP, remote_dir: str) -> None:
    """Walk from FTP root into remote_dir, creating folders as needed."""
    cwd_root(ftp)
    parts = [p for p in remote_dir.replace("\\", "/").split("/") if p and p != "."]
    for part in parts:
        try:
            ftp.cwd(part)
        except error_perm:
            ftp.mkd(part)
            ftp.cwd(part)


def upload_file(ftp: FTP, local_file: Path, remote_dir: str, remote_name: str | None = None) -> None:
    if remote_dir.strip("/"):
        ensure_cwd(ftp, remote_dir)
    else:
        cwd_root(ftp)
    name = remote_name or local_file.name
    with local_file.open("rb") as fh:
        ftp.storbinary(f"STOR {name}", fh)
    target = f"{remote_dir.strip('/')}/{name}" if remote_dir.strip("/") else name
    print(f"  ↑ {target}")


def upload_tree(ftp: FTP, local_root: Path, remote_root: str) -> int:
    ensure_cwd(ftp, remote_root)
    count = 0

    for dirpath, dirnames, filenames in os.walk(local_root):
        rel = Path(dirpath).relative_to(local_root).as_posix()
        remote_path = remote_root if rel == "." else f"{remote_root}/{rel}"

        dirnames.sort()
        filenames.sort()

        ensure_cwd(ftp, remote_path)

        for name in filenames:
            local_file = Path(dirpath) / name
            with local_file.open("rb") as fh:
                ftp.storbinary(f"STOR {name}", fh)
            print(f"  ↑ {remote_path}/{name}")
            count += 1

    return count


def connect(cfg: dict[str, str]) -> FTP:
    host = cfg["FTP_HOST"]
    port = int(cfg.get("FTP_PORT", "21"))
    user = cfg["FTP_USER"]
    password = cfg["FTP_PASS"]
    secure = cfg.get("FTP_SECURE", "explicit").lower()

    if secure in {"explicit", "ftps", "tls", "yes", "1"}:
        ctx = ssl.create_default_context()
        # Many shared hosts use shared/self-signed certs
        ctx.check_hostname = False
        ctx.verify_mode = ssl.CERT_NONE
        ftp: FTP = FTP_TLS(context=ctx, timeout=60)
        ftp.connect(host, port)
        ftp.login(user, password)
        ftp.prot_p()
        print(f"Connected with explicit FTPS to {host}:{port}")
        return ftp

    ftp = FTP(timeout=60)
    ftp.connect(host, port)
    ftp.login(user, password)
    print(f"Connected with plain FTP to {host}:{port}")
    return ftp


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Deploy dist/ via FTP to test or production.")
    parser.add_argument(
        "env",
        nargs="?",
        default="test",
        help="Deploy target: test (default) or production",
    )
    return parser.parse_args()


def main() -> None:
    args = parse_args()
    env_key = args.env.strip().lower()
    env = ENV_ALIASES.get(env_key)
    if env is None:
        raise SystemExit(f"Unknown env '{args.env}'. Use: test | production")

    config_path = Path(os.environ.get("CONFIG_FTP", ROOT / "configFTP"))
    cfg = load_config(config_path)

    local_dir = ROOT / cfg.get("LOCAL_DIR", "dist")
    remote_dir = resolve_remote_dir(cfg, env)

    if not local_dir.is_dir():
        raise SystemExit(
            f"Local build missing: {local_dir}\n"
            f"Run: npm run build:{'test' if env == 'test' else 'production'}"
        )

    files = [p for p in local_dir.rglob("*") if p.is_file()]
    if not files:
        raise SystemExit(f"No files in {local_dir}")

    print(f"Env: {env}")
    print(f"Deploying {len(files)} files from {local_dir} → /{remote_dir}/")

    ftp = None
    try:
        try:
            ftp = connect(cfg)
        except Exception as first:
            if cfg.get("FTP_SECURE", "explicit").lower() in {
                "explicit",
                "ftps",
                "tls",
                "yes",
                "1",
            }:
                print(f"FTPS failed ({first}); retrying plain FTP…")
                cfg = {**cfg, "FTP_SECURE": "none"}
                ftp = connect(cfg)
            else:
                raise

        ftp.set_pasv(True)
        uploaded = upload_tree(ftp, local_dir, remote_dir)

        # Secrets live outside the web root (cPanel home), never under public_html
        db_ini = Path(os.environ.get("CONFIG_DB", ROOT / "configDB"))
        if db_ini.is_file():
            subprocess.run(
                [os.environ.get("PYTHON", "python3"), str(ROOT / "scripts" / "generate-db-config-php.py")],
                check=True,
                cwd=ROOT,
            )
            db_php = ROOT / "config.db.php"
            if db_php.is_file():
                upload_file(ftp, db_php, "", "config.db.php")
                print("  (config.db.php uploaded to FTP account root, outside public_html)")

        mail_ini = Path(os.environ.get("CONFIG_MAIL", ROOT / "configMail"))
        if mail_ini.is_file():
            subprocess.run(
                [os.environ.get("PYTHON", "python3"), str(ROOT / "scripts" / "generate-mail-config-php.py")],
                check=True,
                cwd=ROOT,
            )
            mail_php = ROOT / "config.mail.php"
            if mail_php.is_file():
                upload_file(ftp, mail_php, "", "config.mail.php")
                print("  (config.mail.php uploaded to FTP account root, outside public_html)")

        url = (
            "https://poianacozieiretreat.ro/test/"
            if env == "test"
            else "https://poianacozieiretreat.ro/"
        )
        print(f"Done. Uploaded {uploaded} files → {url}")
    finally:
        if ftp is not None:
            try:
                ftp.quit()
            except Exception:
                ftp.close()


if __name__ == "__main__":
    main()
