#!/usr/bin/env python3
"""Upload LOCAL_DIR to FTP_REMOTE_DIR using configFTP (or CONFIG_FTP path)."""

from __future__ import annotations

import os
import ssl
import sys
from ftplib import FTP, FTP_TLS, error_perm
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1]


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


def main() -> None:
    config_path = Path(os.environ.get("CONFIG_FTP", ROOT / "configFTP"))
    cfg = load_config(config_path)

    local_dir = ROOT / cfg.get("LOCAL_DIR", "dist")
    remote_dir = cfg.get("FTP_REMOTE_DIR", "public_html").strip("/") or "public_html"

    if not local_dir.is_dir():
        raise SystemExit(f"Local build missing: {local_dir}\nRun: npm run build")

    files = [p for p in local_dir.rglob("*") if p.is_file()]
    if not files:
        raise SystemExit(f"No files in {local_dir}")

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
        print(f"Done. Uploaded {uploaded} files.")
    finally:
        if ftp is not None:
            try:
                ftp.quit()
            except Exception:
                ftp.close()


if __name__ == "__main__":
    main()
