# Panduan Deploy (Gratis, tanpa kartu kredit)

Pantau berjalan di **satu shared hosting**: [alwaysdata](https://www.alwaysdata.com) paket Free
(PHP 8.5, PostgreSQL, SSH, scheduled tasks, 1 GB, tanpa batas waktu).

```
https://joyce.alwaysdata.net
├── /api/*          → Laravel (REST API)
├── /up             → health check Laravel
└── selain itu      → Nuxt (SPA statis di api/public/spa.html, disajikan Laravel)
```

Frontend dan API **satu domain**, sehingga tidak ada masalah CORS dan cukup satu server.
Konsekuensinya Nuxt dibangun sebagai SPA (`NUXT_SSR=false nuxi generate`), bukan SSR.

| Komponen | Lokasi di server |
|---|---|
| Kode | `~/pantau` (git clone dari GitHub) |
| Web root | `~/www` → symlink ke `~/pantau/api/public` |
| Rahasia | `~/pantau/api/.env` (hanya di server, tidak di git) |
| Database | PostgreSQL alwaysdata `joyce_pantau` (datacenter yang sama) |
| Scheduler | Scheduled task alwaysdata tiap 1 menit: `php /home/joyce/pantau/api/artisan schedule:run` |

---

## Setup pertama kali (sekali saja)

1. **Akun alwaysdata** → paket Free. Panel → *Remote access → SSH* mencatat host `ssh-<akun>.alwaysdata.net`.
2. **Kunci SSH khusus deploy** (di laptop):
   ```
   ssh-keygen -t ed25519 -f ~/.ssh/pantau_alwaysdata -C pantau-deploy
   type %USERPROFILE%\.ssh\pantau_alwaysdata.pub | ssh <akun>@ssh-<akun>.alwaysdata.net "mkdir -p ~/.ssh && cat >> ~/.ssh/authorized_keys"
   ```
3. **Database**: Panel → *Databases → PostgreSQL* → buat user dan database `joyce_pantau` (hak penuh).
4. **Kode + .env** di server:
   ```
   git clone https://github.com/joyceetbg/pantau.git ~/pantau
   cd ~/pantau/api && composer install --no-dev --optimize-autoloader
   # buat .env: APP_ENV=production, APP_DEBUG=false, APP_KEY, APP_URL,
   #            DB_CONNECTION=pgsql, CACHE_STORE=database, SESSION_DRIVER=array, QUEUE_CONNECTION=sync
   ```
   Password database diisi lewat `python scripts/set-db-alwaysdata.py` (kotak isian, tidak tampil di layar),
   yang sekaligus menjalankan migrasi dan seeder akun demo.
5. **Web root**: `mv ~/www ~/www-bawaan && ln -s pantau/api/public ~/www`
6. **Scheduler**: Panel → *Advanced → Scheduled tasks* → *Run the command* →
   `php /home/joyce/pantau/api/artisan schedule:run`, setiap **1 menit**, jangan dicentang *Disable*.

## Deploy update (setiap ada perubahan)

```
git push
sh scripts/deploy-alwaysdata.sh
```

Skrip ini: membangun frontend SPA di laptop → `git pull` + `composer install` + `migrate` + cache config/route/view
di server → mengirim hasil build frontend → mengecek `/up` dan `/login`.

## Masalah umum

| Gejala | Penyebab / solusi |
|---|---|
| Semua request lambat (beberapa detik) | Database jauh dari server. Pakai PostgreSQL alwaysdata, bukan database di benua lain |
| `SQLSTATE[25P02] current transaction is aborted` saat migrate ke Neon | Host Neon `-pooler` (PgBouncer); pakai host langsung tanpa `-pooler` |
| Frontend memanggil `C:/Program Files/Git/api/...` | Git Bash mengubah `/api` jadi path Windows; build dengan `MSYS_NO_PATHCONV=1` |
| Monitor tidak pernah dicek | Scheduled task belum dibuat atau masih *Disabled* |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:cache` lagi |

Detail investigasinya ada di [`TROUBLESHOOTING.md`](../TROUBLESHOOTING.md) nomor 7–10.
