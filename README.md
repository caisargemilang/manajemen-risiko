# Risk Register ITPLN

Aplikasi pencatatan risiko unit kerja berbasis Laravel 10, Breeze (Blade), dan MySQL. Proyek ini sudah disiapkan untuk PHP 8.1 di Laragon.

## Persyaratan

- PHP 8.1 atau lebih baru, dengan ekstensi `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, dan `xml`
- Composer
- Node.js 18 atau lebih baru dan npm
- MySQL aktif (Laragon menyediakan MySQL dan PHP)

## Setup pertama kali

1. Buka Laragon dan pastikan MySQL sudah aktif (Apache opsional jika memakai `php artisan serve`).
2. Buat database kosong bernama `risk_itpln` melalui HeidiSQL atau phpMyAdmin jika belum ada.
3. Pastikan `.env` memakai koneksi MySQL yang sesuai. Nilai awal Laragon: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=risk_itpln`, `DB_USERNAME=root`, `DB_PASSWORD=`. Sesuaikan jika kredensial MySQL Anda berbeda.
4. Buka terminal Laragon di folder `C:\laragon\www\laravel-risk`, lalu jalankan:

   ```sh
   composer install
   npm install
   npm run build
   php artisan migrate
   ```

## Menjalankan aplikasi

Pastikan MySQL Laragon aktif, lalu jalankan dari folder proyek:

```sh
php artisan serve
```

Jangan tutup terminal tersebut selama aplikasi digunakan. Buka <http://127.0.0.1:8000/register> dan daftarkan akun dengan nama unit kerja. Akun baru otomatis memiliki peran `unit`; akun unit hanya dapat melihat, mengisi, mengubah, dan mengunduh risiko miliknya sendiri.

Untuk menjadikan akun PRP sebagai admin, daftarkan akun tersebut terlebih dahulu, lalu ubah perannya melalui HeidiSQL/phpMyAdmin:

```sql
UPDATE users SET role = 'admin' WHERE email = 'admin@itpln.ac.id';
```

Admin dapat membuka dashboard semua unit di <http://127.0.0.1:8000/dashboard> dan melihat, memfilter, serta mengunduh Risk Register semua unit di <http://127.0.0.1:8000/risks>. Akun unit yang membuka dashboard akan langsung diarahkan ke Risk Register. Jika port 8000 sudah terpakai, jalankan `php artisan serve --port=8001` dan buka alamat dengan port 8001.

Untuk pengembangan frontend, jalankan `npm run dev` di terminal terpisah. Jalankan pemeriksaan aplikasi dengan `php artisan test`. Jangan bagikan atau commit file `.env`; gunakan `.env.example` sebagai templat konfigurasi.
