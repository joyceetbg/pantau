<div align="center">

# 📡 Pantau

**Web status monitor: pantau uptime website & API, catat insiden otomatis, dan bagikan halaman status publik.**

[![CI](https://github.com/joyceetbg/pantau/actions/workflows/ci.yml/badge.svg)](https://github.com/joyceetbg/pantau/actions/workflows/ci.yml)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Nuxt](https://img.shields.io/badge/Nuxt-4-00DC82?logo=nuxt&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4+-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)

**[🔗 Demo langsung](https://joyce.alwaysdata.net)** · **[📄 Halaman status contoh](https://joyce.alwaysdata.net/status/demo)** · Akun demo (hanya-baca): `demo@pantau.test` / `password`

</div>

![Dashboard Pantau](docs/screenshots/dashboard.png)

## Tentang

Pantau mengecek website dan endpoint API secara berkala, mencatat status code dan response time,
membuka **insiden** saat layanan down, dan menutupnya otomatis saat pulih. Pemilik layanan bisa
membagikan **halaman status publik** ke pengguna tanpa membocorkan URL internal.

Dibuat sebagai proyek portofolio untuk mendalami **REST API, arsitektur frontend–backend terpisah,
pekerjaan terjadwal (scheduler & queue), dan maintenance aplikasi**.

## Fitur

- 🔐 **Autentikasi token** (Laravel Sanctum) dengan rate limiting login
- 🌐 **Monitor HTTP**: metode GET/HEAD/POST, status code yang diharapkan, interval 1–60 menit, timeout
- ⚙️ **Pengecekan otomatis** lewat scheduler + queue worker; cek manual dengan satu klik
- 🚨 **Insiden otomatis**: dibuka setelah 2 kegagalan berturut-turut (mencegah *false alarm*), ditutup saat pulih
- 🔒 **Cek sertifikat SSL** harian beserta peringatan sebelum kedaluwarsa
- 📈 **Statistik**: uptime 24 jam / 7 hari / 30 hari, grafik response time, min/maks/P95, heartbeat 40 cek terakhir
- 📄 **Halaman status publik** (SSR, ramah SEO) dengan bar uptime harian 30 hari
- 🌗 **Dark mode**, responsif di HP, aksesibel (label ARIA, navigasi keyboard)
- 🛡️ **Proteksi SSRF**: server menolak mengecek alamat privat/lokal (`127.0.0.1`, `192.168.x.x`, dll.)
- 👀 **Akun demo hanya-baca**: pengunjung bisa mencoba tanpa merusak data demo

## Tangkapan layar

| Detail monitor | Halaman status publik |
|---|---|
| ![Detail](docs/screenshots/detail.png) | ![Status](docs/screenshots/status.png) |

| Login | Dark mode |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dark mode](docs/screenshots/dark.png) |

## Arsitektur

```
┌──────────────┐   REST API (JSON + token Bearer)   ┌────────────────────────┐
│ web/ (Nuxt 4)│ ─────────────────────────────────▶ │ api/ (Laravel 13)      │
│ dashboard,   │                                    │ ├─ Controller + Policy │
│ status page  │ ◀───────────────────────────────── │ ├─ Scheduler (cron)    │
└──────────────┘                                    │ └─ Queue worker        │
                                                    └───────────┬────────────┘
                                                                │ HTTP / TLS
                                                                ▼
                                                     Website & API yang dipantau
```

Alur pengecekan:
1. Cron menjalankan `schedule:run` tiap menit → perintah `monitors:dispatch`.
2. Monitor yang sudah waktunya (`next_check_at <= now`) dikirim sebagai job `CheckMonitor` ke antrian
   (`ShouldBeUnique` mencegah satu monitor dicek dobel).
3. `MonitorChecker` melakukan request, menyimpan hasil ke `monitor_checks`, memperbarui status, dan membuka/menutup insiden.
4. Sertifikat SSL dicek saat pertama kali, lalu diperbarui harian oleh `monitors:check-ssl`.

Rancangan lengkap (database, endpoint, halaman): [`docs/RANCANGAN.md`](docs/RANCANGAN.md)

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13, Laravel Sanctum, Eloquent, Queue, Scheduler |
| Frontend | Nuxt 4 (Vue 3, TypeScript), Tailwind CSS 4, Lucide Icons |
| Database | SQLite (development) / MySQL (production) |
| Kualitas | PHPUnit (42 test, di SQLite & PostgreSQL), Laravel Pint, vue-tsc, GitHub Actions CI |
| Deploy | Shared hosting alwaysdata (SSH, PostgreSQL, scheduled task), skrip deploy satu perintah; image Docker (FrankenPHP, non-root) diuji di CI |

## Menjalankan di lokal

**Prasyarat:** PHP 8.4+, Composer, Node.js 22+

```bash
git clone https://github.com/joyceetbg/pantau.git
cd pantau

# Backend
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed        # membuat akun demo + data 30 hari
php artisan serve                 # http://localhost:8000

# Jalankan di terminal terpisah agar pengecekan otomatis berjalan:
php artisan schedule:work
php artisan queue:work

# Frontend (terminal baru)
cd ../web
npm install
npm run dev                       # http://localhost:3000
```

Login dengan `demo@pantau.test` / `password`.

> Untuk memantau layanan di jaringan lokal saat development, set `PANTAU_ALLOW_PRIVATE_TARGETS=true` di `api/.env`.
> Jangan aktifkan di production.

### Testing

```bash
cd api && php artisan test           # 42 test
cd api && vendor/bin/pint --test     # gaya kode
cd web && npx nuxi typecheck         # pengecekan tipe TypeScript
```

## Deploy

Live di **https://joyce.alwaysdata.net** (shared hosting gratis): API Laravel dan frontend Nuxt
dalam satu domain, database PostgreSQL di datacenter yang sama, scheduler lewat scheduled task.
Update cukup `sh scripts/deploy-alwaysdata.sh`. Panduan lengkap: [`docs/DEPLOY.md`](docs/DEPLOY.md)

## Endpoint API

Semua endpoint diawali `/api`. Endpoint bertanda 🔒 memerlukan header `Authorization: Bearer <token>`.

| Metode | Endpoint | Keterangan |
|---|---|---|
| POST | `/register` | Daftar, mengembalikan token |
| POST | `/login` | Masuk, mengembalikan token |
| POST | `/logout` 🔒 | Hapus token aktif |
| GET | `/me` 🔒 | Profil pengguna |
| GET | `/monitors` 🔒 | Daftar monitor + uptime 24 jam + heartbeat |
| POST | `/monitors` 🔒 | Tambah monitor |
| GET | `/monitors/{id}` 🔒 | Detail + uptime 24j/7h/30h |
| PUT/PATCH | `/monitors/{id}` 🔒 | Ubah (mendukung perubahan sebagian) |
| DELETE | `/monitors/{id}` 🔒 | Hapus |
| POST | `/monitors/{id}/check` 🔒 | Cek sekarang |
| GET | `/monitors/{id}/checks?period=24h\|7d\|30d` 🔒 | Riwayat cek untuk grafik |
| GET | `/monitors/{id}/incidents` 🔒 | Riwayat insiden (paginasi) |
| GET | `/status/{username}` | Halaman status publik |
| POST | `/cron/run` | Pemicu scheduler untuk hosting tanpa cron (header `Bearer <PANTAU_CRON_TOKEN>`) |

Contoh:

```bash
curl -X POST http://localhost:8000/api/monitors \
  -H "Authorization: Bearer <token>" -H "Accept: application/json" \
  -d name="Website Kampus" -d url="https://contoh.ac.id" -d interval_minutes=5
```

## Keamanan

- **Otorisasi** lewat Policy: pengguna hanya bisa mengakses monitor miliknya (diuji otomatis).
- **SSRF**: target yang di-resolve ke IP privat/lokal ditolak sebelum request dikirim.
- **Rate limiting** pada login/daftar, cek manual, dan halaman status publik.
- **CORS** dibatasi ke domain frontend (`FRONTEND_URL`).
- **Trusted proxies** agar rate limit tetap per pengunjung di belakang load balancer.
- Endpoint cron memakai token rahasia (`hash_equals`) dan tersembunyi (404) jika token tidak diset.
- Halaman status publik **tidak menampilkan URL** monitor.

## Troubleshooting

Masalah nyata yang ditemui selama pengembangan beserta analisis penyebab dan solusinya
didokumentasikan di [`TROUBLESHOOTING.md`](TROUBLESHOOTING.md), di antaranya:

- Bug nilai default model Eloquent yang lolos dari test berbasis factory
- Perubahan perilaku `@apply` di Tailwind CSS v4
- Prop boolean opsional di Vue yang otomatis bernilai `false`
- Pesan error OpenSSL yang tertutup oleh `error_get_last()`
- Rate limit yang memblokir semua pengunjung di belakang proxy
- Seeder yang akan crash di production karena Faker hanya dependensi dev
- Tiga hosting gratis gagal dipakai (kartu kredit, kuota 0, verifikasi akun) dan perpindahan ke shared hosting
- Request 7–8 detik karena database di benua lain: diukur, lalu database dipindah ke datacenter yang sama
- Migrasi gagal lewat connection pooler, dan path `/api` yang diubah Git Bash saat build

## Rencana pengembangan

- [ ] Notifikasi email & Telegram saat down/pulih
- [x] Deploy gratis di shared hosting (alwaysdata) dengan skrip deploy satu perintah, lihat [`docs/DEPLOY.md`](docs/DEPLOY.md)
- [ ] Deploy di VPS sendiri (Nginx + Supervisor + cron)
- [ ] Monitor kata kunci (cek isi halaman, bukan hanya status code)
- [ ] Jendela maintenance terjadwal

## Pembuat

**joyceetbg**: [GitHub](https://github.com/joyceetbg)
