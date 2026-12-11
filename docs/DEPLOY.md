# Panduan Deploy (Gratis)

| Bagian | Layanan | Paket |
|---|---|---|
| Database | [Neon](https://neon.com) (PostgreSQL) | Free: 1 GB, tidak kedaluwarsa |
| Backend (Laravel) | [Render](https://render.com) (Docker) | Free: tertidur setelah 15 menit tanpa traffic |
| Frontend (Nuxt) | [Vercel](https://vercel.com) | Hobby (gratis) |
| Scheduler | GitHub Actions (`.github/workflows/cron.yml`) | Gratis untuk repo publik |

Render Free tidak punya cron dan tertidur saat sepi, jadi GitHub Actions memanggil
`POST /api/cron/run` tiap 5 menit: menjalankan pengecekan **dan** menjaga server tetap bangun.

> **Keterbatasan versi gratis** (penting untuk dijelaskan saat ditanya):
> - Cron GitHub Actions minimal tiap 5 menit dan kadang terlambat beberapa menit,
>   jadi interval 1 menit efektif menjadi ±5 menit.
> - Jika server sempat tertidur, request pertama butuh ±1 menit untuk membangunkannya.
> - GitHub menonaktifkan workflow terjadwal jika repo tidak ada aktivitas selama 60 hari.

---

## 1. Database: Neon

1. Daftar di neon.com (bisa login dengan GitHub).
2. **Create project** → nama `pantau`, region **Singapore** (terdekat dengan Indonesia & Render Singapore).
3. Salin **Connection string** (format `postgresql://user:pass@host/neondb?sslmode=require`).
   Simpan untuk langkah 2. Jangan pernah commit string ini ke git.

## 2. Backend: Render

1. Buat `APP_KEY` di laptop:
   ```bash
   cd api && php artisan key:generate --show
   ```
2. Daftar di render.com dengan akun GitHub.
3. **New → Blueprint** → pilih repo `pantau`. Render membaca `render.yaml` otomatis.
4. Isi variabel yang diminta:
   | Variabel | Nilai |
   |---|---|
   | `APP_KEY` | hasil langkah 1 (diawali `base64:`) |
   | `DB_URL` | connection string Neon |
   | `APP_URL` | isi sementara `https://pantau-api.onrender.com`, sesuaikan setelah URL asli keluar |
   | `FRONTEND_URL` | isi sementara `http://localhost:3000`, ganti setelah langkah 3 |
5. **Apply**. Build pertama ±5–10 menit. Saat start, container otomatis menjalankan migrasi dan membuat akun demo.
6. Cek: buka `https://<nama-service>.onrender.com/up` → harus tampil halaman "Application up".
7. Buka tab **Environment** → salin nilai `PANTAU_CRON_TOKEN` (dibuat otomatis) untuk langkah 4.

## 3. Frontend: Vercel

1. Daftar di vercel.com dengan akun GitHub.
2. **Add New → Project** → import repo `pantau`.
3. **Root Directory**: `web` (framework terdeteksi otomatis: Nuxt).
4. **Environment Variables**: `NUXT_PUBLIC_API_BASE` = `https://<nama-service>.onrender.com/api`
5. **Deploy**. Catat URL-nya, mis. `https://pantau-xxx.vercel.app`.
6. Kembali ke Render → Environment → ubah `FRONTEND_URL` ke URL Vercel tersebut (tanpa `/` di akhir) → Save
   (Render otomatis deploy ulang). Tanpa ini browser akan memblokir request karena CORS.

## 4. Scheduler: GitHub Actions

Di GitHub: repo → **Settings → Secrets and variables → Actions**
- Tab **Variables** → New variable: `API_URL` = `https://<nama-service>.onrender.com`
- Tab **Secrets** → New secret: `PANTAU_CRON_TOKEN` = nilai dari Render

Lalu tab **Actions → Cron → Run workflow** untuk mencoba sekali. Harus hijau dan menampilkan
`"dispatch":"... monitor dikirim ke antrian."`.

## 5. Selesai: cek akhir

- [ ] `https://pantau-xxx.vercel.app/login` → tombol "Isi otomatis akun demo" → masuk dashboard
- [ ] Banner "Mode demo" muncul; tombol Tambah monitor ditolak dengan pesan yang jelas
- [ ] "Cek sekarang" di monitor *API Produk* → Up dengan response time nyata
- [ ] `https://pantau-xxx.vercel.app/status/demo` tampil tanpa login
- [ ] Ganti link `#` di bagian atas README dengan URL demo
- [ ] Tambahkan URL Vercel ke kolom **Website** repo GitHub (ikon ⚙️ di bagian About)

## Troubleshooting deploy

| Gejala | Kemungkinan penyebab |
|---|---|
| Halaman Vercel error 500 / lama sekali | Render sedang tidur (tunggu 1 menit) atau `NUXT_PUBLIC_API_BASE` salah |
| Login gagal "Tidak dapat terhubung ke server" | `FRONTEND_URL` di Render belum diisi URL Vercel (CORS) |
| Build Render gagal di `composer install` | Cek log; pastikan memakai Dockerfile (PHP 8.4) |
| Render: `SQLSTATE ... could not translate host name` | `DB_URL` salah salin / kurang `?sslmode=require` |
| Workflow Cron tidak jalan | Variable `API_URL` belum dibuat (job dilewati) |

Catat setiap masalah baru di [`TROUBLESHOOTING.md`](../TROUBLESHOOTING.md).
