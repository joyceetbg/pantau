# Rancangan Pantau — Web Status Monitor

## Tujuan
Memantau ketersediaan (uptime) website dan API: cek berkala, catat response time,
buka/tutup insiden otomatis, kirim notifikasi, dan tampilkan halaman status publik.

## Arsitektur

```
┌──────────────┐  REST API (JSON, token Sanctum)  ┌──────────────────────┐
│  web/ (Nuxt) │ ───────────────────────────────▶ │  api/ (Laravel)      │
│  dashboard + │                                  │  - Controller + API  │
│  status page │ ◀─────────────────────────────── │  - Scheduler (cron)  │
└──────────────┘                                  │  - Queue worker      │
                                                  └─────────┬────────────┘
                                                            │ HTTP check
                                                            ▼
                                                  Website / API yang dipantau
```

Alur pengecekan:
1. `schedule:run` (cron tiap menit) menjalankan perintah `monitors:dispatch`.
2. Perintah itu mencari monitor aktif yang sudah waktunya dicek → kirim job `CheckMonitor` ke antrian.
3. Job melakukan HTTP request, menyimpan hasil ke `monitor_checks`, memperbarui status monitor.
4. Jika gagal berturut-turut ≥ ambang batas → buka `incident` + kirim notifikasi "DOWN".
5. Jika kembali normal → tutup insiden + kirim notifikasi "PULIH".

## Database

**users** — bawaan Laravel.

**monitors**
| kolom | tipe | keterangan |
|---|---|---|
| id | bigint | |
| user_id | fk users | pemilik |
| name | string | nama tampilan |
| url | string | alamat yang dicek |
| method | enum GET/HEAD/POST | |
| expected_status | smallint | default 200 |
| interval_minutes | smallint | 1 / 5 / 15 / 30 / 60 |
| timeout_seconds | smallint | default 10 |
| is_active | bool | |
| is_public | bool | tampil di halaman status publik |
| status | enum up/down/pending | status terakhir |
| consecutive_failures | smallint | untuk ambang insiden |
| last_checked_at | timestamp null | |
| ssl_expires_at | timestamp null | hasil cek SSL harian |

**monitor_checks**
| kolom | tipe | keterangan |
|---|---|---|
| id | bigint | |
| monitor_id | fk | |
| is_up | bool | |
| status_code | smallint null | null jika koneksi gagal |
| response_time_ms | int null | |
| error | string null | pesan error (timeout, DNS, dll.) |
| checked_at | timestamp | index (monitor_id, checked_at) |

**incidents**
| kolom | tipe | keterangan |
|---|---|---|
| id | bigint | |
| monitor_id | fk | |
| started_at | timestamp | |
| resolved_at | timestamp null | null = masih berlangsung |
| cause | string | error/ status code penyebab |

## Endpoint API (prefix `/api`)

| Metode | Endpoint | Fungsi | Auth |
|---|---|---|---|
| POST | /register | daftar akun | - |
| POST | /login | dapat token | - |
| POST | /logout | hapus token | ✔ |
| GET | /me | profil | ✔ |
| GET | /monitors | daftar monitor + ringkasan uptime | ✔ |
| POST | /monitors | tambah monitor | ✔ |
| GET | /monitors/{id} | detail | ✔ |
| PUT | /monitors/{id} | ubah | ✔ |
| DELETE | /monitors/{id} | hapus | ✔ |
| POST | /monitors/{id}/check | cek sekarang (manual) | ✔ |
| GET | /monitors/{id}/checks | riwayat cek (untuk grafik) | ✔ |
| GET | /monitors/{id}/incidents | riwayat insiden | ✔ |
| GET | /status/{username} | halaman status publik | - |

## Halaman Nuxt
- `/login`, `/register`
- `/` dashboard: kartu ringkasan (total, up, down, rata-rata response time), tabel monitor
- `/monitors/new`, `/monitors/[id]/edit`
- `/monitors/[id]`: grafik response time, uptime 24j/7h/30h, daftar insiden
- `/status/[username]`: halaman status publik

## Tahapan
1. Setup monorepo, Laravel API, Nuxt
2. Auth + CRUD monitor (API + test)
3. Mesin pengecek: scheduler, job, insiden
4. Dashboard Nuxt
5. Notifikasi (email/Telegram), cek SSL, halaman status publik
6. Test, CI GitHub Actions, deploy, README, TROUBLESHOOTING.md
