# Catatan Troubleshooting

Catatan masalah nyata yang ditemui selama pengembangan & deploy Pantau.
Format: **Gejala → Penyebab → Solusi → Pencegahan**.

---

## 1. Cek monitor gagal: `timeout(): Argument #1 ($seconds) must be of type int|float, null given`

**Gejala**
Monitor yang *baru saja dibuat* langsung dicek dan selalu DOWN dengan error di atas.
Semua test otomatis lolos, error baru muncul saat uji coba manual via `php artisan tinker`.

**Penyebab**
Kolom `timeout_seconds` punya nilai default `10` di **database**, tetapi model Eloquent
yang baru dibuat dengan `create()` tidak otomatis membaca ulang nilai default dari database.
Akibatnya `$monitor->timeout_seconds` bernilai `null` sampai model di-`refresh()`.
Test tidak menangkapnya karena factory selalu mengisi semua kolom secara eksplisit.

**Solusi**
Menambahkan nilai default yang sama di properti `$attributes` pada model `Monitor`,
sehingga model baru langsung punya nilai default tanpa query tambahan.

**Pencegahan**
Menambah test regresi `test_newly_created_monitor_uses_default_settings` yang membuat
monitor hanya dengan `name` + `url` (tanpa factory) lalu langsung mengeceknya.

**Pelajaran:** test yang memakai factory bisa menyembunyikan bug karena datanya "terlalu lengkap".

---

## 2. Nuxt error 500: `Cannot apply unknown utility class 'btn'`

**Gejala**
Semua halaman Nuxt menampilkan error 500 (Vite Error) setelah menambahkan class `.btn-primary`
yang memakai `@apply btn ...` di `main.css`.

**Penyebab**
Di Tailwind CSS v4, class buatan sendiri yang ditulis di `@layer components { .btn {...} }`
tidak dikenal sebagai *utility*, sehingga tidak bisa dipakai di `@apply` class lain.
(Di Tailwind v3 cara ini masih jalan, jadi banyak tutorial lama yang menyesatkan.)

**Solusi**
Mendaftarkan class dengan direktif `@utility btn { ... }` (bukan `@layer components`).

**Pencegahan**
Selalu cek versi mayor library sebelum mengikuti tutorial; baca panduan upgrade v3 → v4.

---

## 3. Halaman status publik: semua layanan tampil "Dijeda" padahal Up

**Gejala**
Di `/status/{username}` badge semua monitor bertuliskan "Dijeda", padahal di dashboard statusnya Up.

**Penyebab**
Komponen `StatusBadge` punya prop opsional `active?: boolean`. Di Vue, prop bertipe `Boolean`
yang **tidak diisi** otomatis bernilai `false` (bukan `undefined`), sehingga
kondisi `active === false` terpenuhi dan badge menampilkan "Dijeda".
Dashboard tidak terkena karena selalu mengirim `:active="m.is_active"`.

**Solusi**
`withDefaults(defineProps<...>(), { active: true })`.

**Pencegahan**
Untuk prop boolean opsional, selalu tentukan nilai default secara eksplisit.

---

## 4. Cek SSL: semua kegagalan dilaporkan sebagai "Gagal terhubung" (pesan tidak berguna)

**Gejala**
Saat diuji dengan server HTTPS lokal bersertifikat *self-signed* (`openssl s_server`),
aplikasi melaporkan "Gagal terhubung untuk membaca sertifikat SSL", padahal penyebab
sebenarnya adalah sertifikat yang tidak valid.

**Penyebab**
Saat handshake TLS gagal, PHP memunculkan **tiga warning berurutan**:
1. `SSL operation failed ... certificate verify failed` ← informasi penting
2. `Failed to enable crypto`
3. `Unable to connect to ssl://localhost:8443 (Unknown error)`

Kode lama memakai `@stream_socket_client()` + `error_get_last()`, yang hanya mengembalikan
warning **terakhir** (paling tidak informatif). Variabel `$errstr` juga kosong.

**Solusi**
Mengganti operator `@` dengan `set_error_handler()` sementara untuk mengumpulkan **semua**
warning, lalu menerjemahkannya ke pesan yang ramah pengguna (`SslCertificateChecker::humanize`).

**Pencegahan**
Unit test `SslCertificateCheckerTest` memakai pesan error asli hasil uji coba ini.

**Cara reproduksi**
```bash
openssl req -x509 -newkey rsa:2048 -nodes -keyout key.pem -out cert.pem -days 42 -subj "/CN=localhost"
openssl s_server -accept 8443 -cert cert.pem -key key.pem -www
```

---

## 5. Rate limit login memblokir semua orang sekaligus di hosting

**Gejala (ditemukan sebelum deploy, lewat test)**
Di belakang proxy/load balancer (Render, Vercel, Nginx), setelah 10 percobaan login gagal dari
*satu* pengunjung, pengunjung lain juga mendapat `429 Too Many Requests`.

**Penyebab**
Rate limiter Laravel mengelompokkan request berdasarkan IP. Tanpa konfigurasi *trusted proxies*,
`$request->ip()` mengembalikan IP proxy (sama untuk semua pengunjung), bukan IP asli dari
header `X-Forwarded-For`.

**Solusi**
`$middleware->trustProxies(at: '*')` di `bootstrap/app.php`.

**Pencegahan**
Test `test_login_rate_limit_is_per_client_ip_behind_proxy` mensimulasikan dua pengunjung di
belakang proxy yang sama. Test ini sudah dibuktikan **gagal** tanpa perbaikan (429 alih-alih 422).

---

## 6. Seeder akun demo akan crash di production (Faker tidak terpasang)

**Gejala (ditemukan saat menyiapkan Dockerfile)**
`DatabaseSeeder` memakai `User::factory()` dan `Monitor::factory()`. Factory memanggil `fake()`
(library Faker), padahal Faker adalah dependensi **dev** dan tidak diinstal oleh
`composer install --no-dev` di image Docker. `php artisan db:seed` saat container start akan gagal.

**Solusi**
Seeder membuat data langsung dengan `User::create()` dan `$user->monitors()->create()`;
factory tetap dipakai khusus untuk test.

**Pencegahan**
Job CI **Docker image** membangun image production asli, menjalankan container
(termasuk migrasi + seeder) dan memanggil `/api/status/demo`. Jika seeder gagal, CI merah.

**Pelajaran:** mencoba mensimulasikan `--no-dev` di laptop (memindahkan folder Faker, membuat
autoloader `--no-dev`) tidak akurat, karena *package discovery* Laravel membaca
`vendor/composer/installed.json` yang tetap berisi paket dev. Cara yang benar adalah membangun
image yang sesungguhnya, dan itu dilakukan di CI.

---

## 7. Hosting gratis pertama gagal dipakai (Render, Hugging Face, Vercel)

**Gejala**
- Render Free: Blueprint dan Web Service manual sama-sama meminta kartu kredit.
- Hugging Face Spaces (Docker): Space berhenti di `PAUSED` dengan
  `Quota exceeded for flavor cpu-basic (requested=1): current=0, limit=0`.
- Vercel: login ditolak, "Your account requires further verification".

**Penyebab**
Kebijakan anti-penyalahgunaan di paket gratis: akun baru diminta kartu/verifikasi, dan kuota CPU gratis
Hugging Face untuk akun baru bernilai 0 (dilaporkan banyak pengguna di forum resminya).

**Solusi**
Pindah ke shared hosting PHP (alwaysdata Free): SSH, PostgreSQL, dan scheduled task tersedia tanpa kartu.
Frontend Nuxt dibangun sebagai SPA statis dan disajikan oleh Laravel dari domain yang sama,
sehingga tidak butuh hosting frontend terpisah dan tidak ada urusan CORS.

**Pencegahan / pelajaran**
Cek syarat akun (kartu, kuota) **sebelum** menyesuaikan kode ke platform tertentu. Karena aplikasinya
tidak terikat platform (Dockerfile tetap diuji di CI), perpindahan hosting hanya mengubah cara deploy.

## 8. Migrasi ke Neon gagal: `SQLSTATE[25P02]: current transaction is aborted`

**Gejala**
`php artisan migrate` gagal di migrasi pertama; error asli tertutup oleh 25P02.

**Investigasi**
Menjalankan `up()` migrasi yang sama **di luar transaksi** lewat skrip kecil berhasil,
jadi SQL-nya benar dan masalah ada pada koneksi. Connection string memakai host `...-pooler...`.

**Penyebab**
Host `-pooler` Neon melewati PgBouncer mode transaksi, yang tidak cocok dengan cara Laravel
menjalankan migrasi dalam transaksi.

**Solusi**
Memakai host langsung (tanpa `-pooler`) untuk aplikasi ini.

## 9. Semua request lambat 7–8 detik setelah deploy

**Gejala**
Login di web "diam" (tidak ada respons), tes `curl` ke `/api/login` butuh ±7,5 detik,
padahal `/up` (tanpa database) hanya ±1 detik.

**Investigasi** (diukur dari server)
| Operasi | Waktu |
|---|---|
| Buka koneksi + query pertama ke Neon | 2.694 ms |
| Query berikutnya (rata-rata) | 464 ms |
| bcrypt verifikasi password | 727 ms |

**Penyebab**
Server di Paris, database di Singapura: setiap query menempuh setengah keliling dunia,
dan satu request login menjalankan beberapa query (rate limiter di cache database, user, token).

**Solusi**
Database dipindah ke PostgreSQL alwaysdata di datacenter yang sama (migrasi per tabel turun
ke 2–37 ms, login ±1 detik). `BCRYPT_ROUNDS=10` untuk CPU shared hosting
(hash lama otomatis di-rehash saat login).

**Pencegahan**
Letakkan database **sedekat mungkin** dengan aplikasi, dan ukur latensi query sebelum menyalahkan kode.

## 10. Frontend hasil build memanggil `C:/Program Files/Git/api/login`

**Gejala**
Build SPA dengan `NUXT_PUBLIC_API_BASE=/api` dari Git Bash menghasilkan
`apiBase:"C:/Program Files/Git/api"` di HTML.

**Penyebab**
Git Bash (MSYS) otomatis mengubah argumen/env yang terlihat seperti path Unix (`/api`) menjadi path Windows.

**Solusi**
Build dengan `MSYS_NO_PATHCONV=1` (sudah ada di `scripts/deploy-alwaysdata.sh`),
dan selalu periksa hasil build: `grep apiBase .output/public/200.html`.

