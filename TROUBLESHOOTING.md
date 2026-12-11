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
