"""
Deploy Pantau API ke Hugging Face Space dari laptop, dalam satu perintah.

Yang dilakukan:
  1. Mengisi secrets & variables Space (dari file .secrets.env, tidak pernah dicetak ke layar)
  2. Mengunggah isi folder api/ (versi commit terakhir) + README ber-header `sdk: docker`
  3. Space otomatis build ulang

Pemakaian (dari folder pantau):
    python scripts/deploy-hf.py
"""

import io
import subprocess
import sys
import tarfile
import tempfile
from pathlib import Path

from huggingface_hub import HfApi

ROOT = Path(__file__).resolve().parent.parent
SECRETS_FILE = ROOT / ".secrets.env"
SPACE = "joyceetbg/pantau-api"
API_URL = "https://joyceetbg-pantau-api.hf.space"

SECRET_KEYS = ["APP_KEY", "DB_URL", "PANTAU_CRON_TOKEN"]
VARIABLES = {
    "DB_CONNECTION": "pgsql",
    "APP_URL": API_URL,
    "QUEUE_CONNECTION": "sync",
    "CACHE_STORE": "database",
    "SESSION_DRIVER": "array",
}

README = """---
title: Pantau API
emoji: 📡
colorFrom: green
colorTo: gray
sdk: docker
app_port: 8080
pinned: false
---

Backend REST API untuk [Pantau](https://github.com/joyceetbg/pantau).
Di-deploy otomatis; jangan edit file di Space ini secara langsung.
"""


def ask_missing(values: dict[str, str]) -> None:
    """Tampilkan kotak isian untuk nilai yang belum ada, lalu simpan ke .secrets.env."""
    import tkinter as tk
    from tkinter import simpledialog

    prompts = {
        "DB_URL": ("1/2: Connection string Neon",
                   "Tempel connection string dari Neon (tombol Connect).\nDiawali postgresql://   (Ctrl+V lalu OK)"),
        "HF_TOKEN": ("2/2: Token Hugging Face",
                     "Tempel token Hugging Face tipe Write.\nDiawali hf_   (Ctrl+V lalu OK)"),
    }
    root = tk.Tk()
    root.withdraw()
    root.attributes("-topmost", True)
    for key, (title, text) in prompts.items():
        if values.get(key):
            continue
        answer = simpledialog.askstring(title, text, show="•", parent=root)
        if not answer:
            sys.exit("Dibatalkan.")
        values[key] = answer.strip()
    root.destroy()

    lines = [line for line in SECRETS_FILE.read_text(encoding="utf-8").splitlines()
             if not line.startswith(("DB_URL=", "HF_TOKEN="))] if SECRETS_FILE.exists() else []
    lines += [f"DB_URL={values['DB_URL']}", f"HF_TOKEN={values['HF_TOKEN']}"]
    SECRETS_FILE.write_text("\n".join(lines) + "\n", encoding="utf-8")


def read_secrets() -> dict[str, str]:
    values = {}
    for line in (SECRETS_FILE.read_text(encoding="utf-8").splitlines() if SECRETS_FILE.exists() else []):
        line = line.strip()
        if line and not line.startswith("#") and "=" in line:
            key, value = line.split("=", 1)
            values[key.strip()] = value.strip().strip('"').strip("'")
    # Tanya ulang lewat kotak isian jika kosong atau formatnya salah.
    if not values.get("DB_URL", "").startswith("postgresql://"):
        values.pop("DB_URL", None)
    if not values.get("HF_TOKEN", "").startswith("hf_"):
        values.pop("HF_TOKEN", None)
    if "DB_URL" not in values or "HF_TOKEN" not in values:
        ask_missing(values)
    missing = [k for k in ["HF_TOKEN", *SECRET_KEYS] if not values.get(k) or "TEMPEL" in values[k]]
    if missing:
        sys.exit(f"Isi dulu di .secrets.env: {', '.join(missing)}")
    if not values["DB_URL"].startswith("postgresql://"):
        sys.exit("DB_URL harus diawali postgresql:// (salin dari tombol Connect di Neon).")
    if not values["HF_TOKEN"].startswith("hf_"):
        sys.exit("HF_TOKEN harus diawali hf_ (dari Hugging Face → Settings → Access Tokens).")
    return values


def export_api_folder(target: Path) -> None:
    """Ambil isi api/ dari commit terakhir (bukan file lokal yang belum di-commit)."""
    archive = subprocess.run(["git", "archive", "--format=tar", "HEAD:api"], cwd=ROOT, check=True, capture_output=True).stdout
    with tarfile.open(fileobj=io.BytesIO(archive)) as tar:
        tar.extractall(target, filter="data")
    (target / "public" / "favicon.ico").unlink(missing_ok=True)
    (target / "README.md").write_text(README, encoding="utf-8")


def main() -> None:
    # Terminal Windows memakai encoding cp1252 yang tidak bisa menampilkan simbol seperti ✓.
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    values = read_secrets()
    api = HfApi(token=values["HF_TOKEN"])

    user = api.whoami()["name"]
    print(f"✓ Token valid, login sebagai: {user}")

    print("• Mengirim kode api/ ke Space (Space berubah menjadi Docker)…")
    with tempfile.TemporaryDirectory() as tmp:
        export_api_folder(Path(tmp))
        api.upload_folder(
            folder_path=tmp,
            repo_id=SPACE,
            repo_type="space",
            delete_patterns="*",  # hapus isi Static Space bawaan
            commit_message="Deploy dari laptop (scripts/deploy-hf.py)",
        )
    print("✓ Kode terkirim")

    for key in SECRET_KEYS:
        api.add_space_secret(SPACE, key, values[key])
        print(f"✓ Secret {key} diisi")

    frontend = values.get("FRONTEND_URL") or "http://localhost:3000"
    for key, value in {**VARIABLES, "FRONTEND_URL": frontend}.items():
        api.add_space_variable(SPACE, key, value)
        print(f"✓ Variable {key} = {value}")

    print(f"\nSelesai. Space sedang build (±5–10 menit): https://huggingface.co/spaces/{SPACE}")
    print(f"Lalu cek: {API_URL}/up")


if __name__ == "__main__":
    main()
