# Mediatama

Portal izin menonton video berbasis CodeIgniter 4 dan MySQL 8. Admin mengelola customer, mengunggah video, dan menyetujui permintaan dalam satuan menit. Customer dapat meminta ulang setelah izin berakhir.

## Instalasi

1. Siapkan PHP 8.2+ dengan ekstensi intl, mbstring, mysqli dan fileinfo, Composer, serta database MySQL kosong. Gunakan document root `public/` dan beri proses PHP akses tulis ke `writable/`.
2. Jalankan `composer install`. Salin `env` ke `.env` jika belum ada. Sesuaikan contoh berikut dengan server lokal.

```ini
app.baseURL = 'http://localhost:8080/'
app.indexPage = ''
database.default.hostname = localhost
database.default.database = mediatama
database.default.username = mediatama
database.default.password = 'ganti-dengan-password-mysql'
database.default.port = 3306
```

3. Jalankan `php spark db:seed Setup` sekali. Perintah ini menjalankan [skema MySQL](app/Database/schema.sql) dan menampilkan kata sandi acak admin. Simpan kata sandi tersebut. Jangan impor SQL secara terpisah sebelum menjalankan seeder.
4. Jalankan `php spark serve` untuk pengembangan lokal. Masuk dengan `admin@mediatama.test` dan kata sandi dari langkah 3.

Pada lingkungan Podman FLMP, gunakan `app.baseURL = 'http://localhost:8081/Mediatama/'`. Container FrankenPHP memasok DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD dan DB_PORT. Pengaturan database.default di .env memiliki prioritas. Perintah setup di container adalah `podman exec frankenphp_app php /app/public/Mediatama/spark db:seed Setup`.

## Data dan akses

- Tabel mt_roles menyimpan level akun. mt_users menyimpan akun dan hash kata sandi. mt_videos menyimpan metadata. mt_requests menyimpan permintaan terakhir per pasangan customer dan video.
- Unggah MP4 atau WebM maksimal 60 MB. Sesuaikan upload_max_filesize dan post_max_size PHP agar cukup untuk file dan data formulir. Gunakan codec yang didukung browser.
- Video tersimpan di writable/uploads. Endpoint tonton memeriksa sesi dan waktu server. Data yang sudah diterima perangkat dapat disalin. Sistem ini tidak menyediakan DRM.
- Durasi mulai saat admin menyetujui. Waktu tampil dalam WIB. Muat ulang halaman customer setelah persetujuan. Penggantian file menghapus izin lama. Pengubahan judul mempertahankan izin.
- Hindari memasukkan .env, file unggahan, sesi, dan data customer nyata ke repositori.

## Uji integrasi

Gunakan lingkungan lokal Podman, Python 3 dengan requests, dan video WebM pendek. Jalankan `python3 tests/video_access.py contoh.webm` lalu masukkan kata sandi admin. Tes membuat data sementara, memeriksa hak akses dan HTTP Range, menunggu 61 detik, meminta ulang, lalu menghapus data uji.
