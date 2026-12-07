# Risk Register ITPLN

Aplikasi pencatatan risiko unit kerja berbasis Laravel 10, Breeze (Blade), dan MySQL. Proyek ini saat ini menggunakan Laravel 10.50.3 dan disiapkan untuk PHP 8.1 di Laragon.

## Persyaratan

- PHP 8.1 atau lebih baru, dengan ekstensi `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, dan `xml`
- Composer
- Node.js 18 atau lebih baru dan npm
- MySQL aktif (Laragon menyediakan MySQL dan PHP)

## Setup pertama kali

1. Buka Laragon dan pastikan MySQL sudah aktif (Apache opsional jika memakai `php artisan serve`).
2. Buat database kosong bernama `risk_itpln` melalui HeidiSQL atau phpMyAdmin jika belum ada.
3. Pastikan `.env` memakai koneksi MySQL yang sesuai. Nilai awal Laragon: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=risk_itpln`, `DB_USERNAME=root`, `DB_PASSWORD=`. Sesuaikan jika kredensial MySQL Anda berbeda.
4. Buka terminal di folder `C:\laragon\www\laravel-risk`, lalu jalankan perintah berikut satu per satu:

   ```sh
   composer install
   npm install
   npm run build
   php artisan migrate
   php artisan db:seed
   ```

Seeder membuat akun admin `admin@itpln.test` dan dua akun unit contoh. Kata sandi acak yang kuat dicetak sekali di terminal saat akun pertama kali dibuat. Simpan dengan aman dan segera ganti setelah login. Menjalankan ulang seeder tidak mengganti kata sandi akun yang sudah ada.

Pendaftaran publik dinonaktifkan. Admin membuat atau mengatur ulang akun unit lewat menu **Kelola Akun Unit**. Setiap akun unit hanya dapat mengakses data risiko unitnya sendiri.

Setiap risiko dicatat melalui enam tahap: identifikasi, penilaian inherent, perlakuan, target residual, hasil skor, dan monitoring. Akun unit dapat menambahkan hingga tiga risiko lain dalam satu pengisian; semuanya divalidasi dan disimpan sebagai catatan terpisah. Kategori skor mengikuti rentang 1–4 Rendah, 5–9 Moderat, 10–15 Tinggi, dan 16–25 Ekstrem. Kategori *risk appetite* memakai matriks kemungkinan-dampak tersendiri dan tidak selalu sama dengan kategori skor. Target residual bukan bukti bahwa tindakan telah selesai.

## Menjalankan aplikasi

Pastikan MySQL Laragon aktif, lalu jalankan dari folder proyek:

```sh
php artisan serve
```

Jangan tutup terminal tersebut selama aplikasi digunakan. Buka <http://127.0.0.1:8000/login> dan masuk dengan akun yang dibuat admin atau seeder. Admin dapat membuka dashboard, mengelola akun unit, dan melihat serta memfilter daftar risiko semua unit. Jika port 8000 sudah terpakai, jalankan `php artisan serve --port=8001` dan buka alamat dengan port 8001.

Untuk pengembangan frontend, jalankan `npm run dev` di terminal terpisah. Jalankan pemeriksaan aplikasi dengan `php artisan test`. Jangan bagikan atau commit file `.env`; gunakan `.env.example` sebagai templat konfigurasi.

## Pengaturan production

Sebelum aplikasi diakses publik, atur sekurang-kurangnya `APP_ENV=production` dan `APP_DEBUG=false` di `.env`, gunakan kata sandi database yang kuat, lalu jalankan `php artisan config:cache`. Jangan gunakan kredensial contoh untuk deployment.
