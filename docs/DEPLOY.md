# Panduan Deploy (Gratis, tanpa kartu kredit)

| Bagian | Layanan | Paket |
|---|---|---|
| Database | [Neon](https://neon.com) (PostgreSQL) | Free: 1 GB, tidak kedaluwarsa |
| Backend (Laravel) | [Hugging Face Spaces](https://huggingface.co/spaces) (Docker) | CPU Basic gratis, tanpa kartu |
| Frontend (Nuxt) | [Vercel](https://vercel.com) | Hobby (gratis) |
| Deploy otomatis API | GitHub Actions (`.github/workflows/deploy-api.yml`) | Gratis untuk repo publik |
| Scheduler | GitHub Actions (`.github/workflows/cron.yml`) | Gratis untuk repo publik |

Hosting gratis tidak punya cron, jadi GitHub Actions memanggil `POST /api/cron/run` tiap 5 menit:
menjalankan pengecekan **dan** menjaga server tetap bangun.

> **Kenapa bukan Render?** Render Free awalnya dipilih (`render.yaml` masih ada sebagai alternatif),
> tetapi saat deploy Render meminta verifikasi kartu kredit untuk akun ini.
> Hugging Face Spaces menjalankan Dockerfile yang sama tanpa kartu.

> **Keterbatasan versi gratis** (penting untuk dijelaskan saat ditanya):
> - Cron GitHub Actions minimal tiap 5 menit dan kadang terlambat beberapa menit,
>   jadi interval 1 menit efektif menjadi ±5 menit.
> - Space yang tidak dikunjungi lama bisa tertidur; cron tiap 5 menit mencegahnya.
> - GitHub menonaktifkan workflow terjadwal jika repo tidak ada aktivitas selama 60 hari.

Siapkan di Notepad (semuanya **rahasia**, jangan di-commit):
`DB_URL` (dari Neon), `APP_KEY` (`php artisan key:generate --show`),
`PANTAU_CRON_TOKEN` (`php -r "echo bin2hex(random_bytes(24));"`).

---

## 1. Database: Neon

1. Daftar di neon.com (bisa login dengan GitHub).
2. **Create project** → nama `pantau`, region **AWS Asia Pacific 1 (Singapore)**.
3. Klik **Connect** → salin **connection string** (`postgresql://...?sslmode=require`) ke Notepad.

## 2. Backend: Hugging Face Space

### 2a. Buat Space
1. Daftar di huggingface.co (gratis, tanpa kartu).
2. Klik foto profil → **New Space**:
   - **Space name**: `pantau-api`
   - **License**: MIT (opsional)
   - **SDK**: **Docker** → template **Blank**
   - **Hardware**: **CPU basic (free)**
   - **Visibility**: **Public** (agar URL API bisa diakses frontend)
3. **Create Space**. Biarkan kosong, isinya dikirim otomatis oleh GitHub Actions.

### 2b. Isi environment di Space
Di halaman Space → **Settings** → **Variables and secrets**:

**New secret** (nilainya tersembunyi):
| Nama | Nilai |
|---|---|
| `APP_KEY` | `base64:...` |
| `DB_URL` | connection string Neon |
| `PANTAU_CRON_TOKEN` | token acak |

**New variable** (nilainya terlihat publik, jadi jangan isi rahasia):
| Nama | Nilai |
|---|---|
| `DB_CONNECTION` | `pgsql` |
| `APP_URL` | `https://<username>-pantau-api.hf.space` |
| `FRONTEND_URL` | `http://localhost:3000` (diganti setelah langkah 3) |
| `QUEUE_CONNECTION` | `sync` |
| `CACHE_STORE` | `database` |
| `SESSION_DRIVER` | `array` |

### 2c. Hubungkan GitHub → Space
1. Hugging Face: foto profil → **Settings** → **Access Tokens** → **Create new token**
   → tipe **Write** → nama `github-deploy` → salin token (`hf_...`).
2. GitHub repo `pantau` → **Settings → Secrets and variables → Actions**:
   - Tab **Secrets** → **New repository secret**: `HF_TOKEN` = token `hf_...`
   - Tab **Variables** → **New repository variable**: `HF_SPACE` = `<username>/pantau-api`
3. GitHub → tab **Actions** → **Deploy API** → **Run workflow**.
4. Kembali ke Space: status **Building** (±5–10 menit) lalu **Running**.
5. Cek `https://<username>-pantau-api.hf.space/up` → halaman "Application up".
   Saat start, container otomatis menjalankan migrasi dan membuat akun demo.

Setelah ini, setiap `git push` yang mengubah `api/` otomatis ter-deploy ulang.

## 3. Frontend: Vercel

1. Daftar di vercel.com dengan akun GitHub.
2. **Add New → Project** → import repo `pantau`.
3. **Root Directory**: `web` (framework terdeteksi otomatis: Nuxt).
4. **Environment Variables**: `NUXT_PUBLIC_API_BASE` = `https://<username>-pantau-api.hf.space/api`
5. **Deploy**. Catat URL-nya, mis. `https://pantau-xxx.vercel.app`.
6. Kembali ke Space → Settings → Variables → ubah `FRONTEND_URL` ke URL Vercel tersebut (tanpa `/` di akhir).
   Space otomatis restart. Tanpa ini browser akan memblokir request karena CORS.

## 4. Scheduler: GitHub Actions

Di GitHub: repo → **Settings → Secrets and variables → Actions**
- Tab **Variables** → New variable: `API_URL` = `https://<username>-pantau-api.hf.space`
- Tab **Secrets** → New secret: `PANTAU_CRON_TOKEN` = token acak yang sama dengan di Space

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
| Halaman Vercel error 500 / lama sekali | Space sedang tidur/building, atau `NUXT_PUBLIC_API_BASE` salah |
| Login gagal "Tidak dapat terhubung ke server" | `FRONTEND_URL` di Space belum diisi URL Vercel (CORS) |
| Workflow **Deploy API** gagal saat push | `HF_TOKEN` bukan tipe Write, atau `HF_SPACE` salah tulis |
| Space status **Runtime error** | Buka tab **Logs** di Space; biasanya secret belum diisi |
| `SQLSTATE ... could not translate host name` | `DB_URL` salah salin / kurang `?sslmode=require` |
| `Permission denied` di storage | Container harus berjalan sebagai UID 1000 (sudah diatur di Dockerfile) |
| Workflow Cron / Deploy API dilewati (abu-abu) | Variable `API_URL` / `HF_SPACE` belum dibuat |

Catat setiap masalah baru di [`TROUBLESHOOTING.md`](../TROUBLESHOOTING.md).
