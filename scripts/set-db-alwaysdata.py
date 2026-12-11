"""
Pindahkan database Pantau ke PostgreSQL milik alwaysdata (satu datacenter dengan server: latensi ~1 ms).
Password database diminta lewat kotak isian dan dikirim langsung ke .env di server (tidak tampil di layar).

    python scripts/set-db-alwaysdata.py
"""

import subprocess
import sys
import tkinter as tk
from pathlib import Path
from tkinter import simpledialog
from urllib.parse import quote

DB_NAME = DB_USER = "joyce_pantau"
DB_HOST = "postgresql-joyce.alwaysdata.net"
SSH = ["ssh", "-i", str(Path.home() / ".ssh" / "pantau_alwaysdata"), "-o", "BatchMode=yes", "joyce@ssh-joyce.alwaysdata.net"]

REMOTE = r"""
set -e
cd ~/pantau/api
read -r NEW_URL
umask 077
cp .env .env.neon-backup
grep -v -e '^DB_URL=' -e '^BCRYPT_ROUNDS=' .env > .env.tmp
printf 'DB_URL=%s\nBCRYPT_ROUNDS=10\n' "$NEW_URL" >> .env.tmp
mv .env.tmp .env
php artisan config:clear -q
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache -q
php artisan tinker --execute='echo "Database baru: ".App\Models\User::count()." user, ".App\Models\Monitor::count()." monitor\n";'
"""


def main() -> None:
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    root = tk.Tk()
    root.withdraw()
    root.attributes("-topmost", True)
    password = simpledialog.askstring(
        "Password database alwaysdata",
        f"Tempel password user database '{DB_USER}'\n(yang kamu buat di panel alwaysdata), lalu OK",
        show="•",
        parent=root,
    )
    root.destroy()
    if not password:
        sys.exit("Dibatalkan.")

    url = f"postgresql://{DB_USER}:{quote(password.strip(), safe='')}@{DB_HOST}:5432/{DB_NAME}"
    result = subprocess.run([*SSH, REMOTE], input=url + "\n", text=True)
    if result.returncode:
        sys.exit("Gagal. Cek nama database/user di panel, lalu jalankan lagi.")
    print("Selesai: API sekarang memakai database alwaysdata.")


if __name__ == "__main__":
    main()
