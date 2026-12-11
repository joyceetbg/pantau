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
