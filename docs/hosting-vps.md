# Hosting SIFORLock di VPS yang sudah berisi Laravel

VPS ini sudah menjalankan proyek lain di `/var/www`. SIFORLock dapat folder, database, dan berkas situs sendiri. Jangan mengubah folder, `.env`, atau berkas situs proyek lama.

Perintah di bawah dijalankan di VPS, kecuali pembangunan aset tampilan.

## 1. Lihat cara situs lama dilayani

```bash
ls /etc/nginx/sites-enabled
php -v
```

Kalau folder Nginx itu ada, salin pola berkas situs lama. Kalau yang ada `/etc/apache2/sites-enabled`, pola yang sama berlaku untuk Apache: berkas baru, `DocumentRoot` ke `public`, jangan menimpa situs lama.

PHP untuk aplikasi ini minimal 8.3. Kalau `php -v` sudah 8.3 atau lebih baru, pakai PHP-FPM yang sama dengan situs lama. Kalau lebih lama, pasang versi kedua (misalnya 8.3) dan arahkan hanya situs SIFORLock ke socket-nya, misalnya `/run/php/php8.3-fpm.sock`. Situs lama tetap di socket yang sekarang.

## 2. Database sendiri

```bash
sudo mysql
```

```sql
CREATE DATABASE siforlock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'siforlock'@'localhost' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON siforlock.* TO 'siforlock'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Jangan memakai database atau user MySQL proyek lama.

## 3. Kode

Bangun tampilan di laptop, karena `public/build` tidak ikut git:

```powershell
npm install
npm run build
```

Di VPS:

```bash
sudo mkdir -p /var/www/siforlock
sudo chown "$USER":"$USER" /var/www/siforlock
git clone <url-repo> /var/www/siforlock
cd /var/www/siforlock
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Salin isi `public/build` dari laptop ke `/var/www/siforlock/public/build`.

Ubah `.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=http://alamat-siforlock

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siforlock
DB_USERNAME=siforlock
DB_PASSWORD=ganti-kata-sandi-ini

LOG_LEVEL=error
```

`APP_URL` adalah alamat yang nanti dipakai browser dan ESP32. Belum ada domain: `http://IP-VPS:8080`.

Lalu:

```bash
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwx storage bootstrap/cache
```

Seeder membuat `faris@siforlock.test` dan `dosen@siforlock.test` dengan kata sandi `password`. Ganti sebelum alamat ini dibuka ke internet:

```bash
php artisan tinker --execute '$user = App\Models\User::where("email", "faris@siforlock.test")->first(); $user->password = "kata-sandi-baru"; $user->save();'
```

Ulangi untuk `dosen@siforlock.test`.

Aplikasi ini tidak menjalankan antrean dan tidak punya jadwal di server. Worker queue dan cron tidak diperlukan.

## 4. Situs web baru

Salin berkas situs lama, lalu ganti hanya nama, root, dan socket kalau PHP-nya berbeda. Contoh Nginx, simpan sebagai `/etc/nginx/sites-available/siforlock`:

```nginx
server {
    listen 8080;
    server_name _;
    root /var/www/siforlock/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

`fastcgi_pass` harus sama dengan socket yang benar-benar dipakai mesin ini. Salin nilai itu dari berkas situs lama kalau PHP-nya cukup baru.

Port 8080 dipakai karena IP yang sama di port 80 sudah dimiliki situs lama. Permintaan ke IP tanpa port akan tetap masuk ke situs lama. Kalau sudah ada subdomain, ganti `listen 8080` menjadi `listen 80` dan `server_name _;` menjadi nama subdomain itu. Jangan mengubah `server_name` situs lama.

```bash
sudo ln -s /etc/nginx/sites-available/siforlock /etc/nginx/sites-enabled/siforlock
sudo nginx -t && sudo systemctl reload nginx
sudo systemctl reload php8.3-fpm
```

Nama unit PHP-FPM mengikuti versi yang dipakai. Kalau `ufw` aktif dan situsnya di port 8080:

```bash
sudo ufw allow 8080/tcp
```

HTTP cukup untuk versi ini. Certbot, kalau nanti ada domain, hanya untuk nama situs SIFORLock. Jangan menjalankan Certbot tanpa `-d`, karena itu bisa mengubah situs lama.

## 5. Cek

Dari laptop:

```bash
curl -I http://IP-VPS:8080/login
curl http://IP-VPS:8080/api/v1/doors/pintu-1/sync
```

Yang pertama menjawab 200. Yang kedua menjawab 404 sampai ada pintu berslug `pintu-1`. Setelah pintu dibuat di dashboard, alamat untuk ESP32 adalah:

```text
http://IP-VPS:8080/api/v1/doors/pintu-1/sync
http://IP-VPS:8080/api/v1/doors/pintu-1/logs
```

API itu tidak memakai token. Siapa pun yang tahu slug bisa membaca daftar UID dan mengirim log. Itu keputusan produk saat ini.

## Pembaruan kode

```bash
cd /var/www/siforlock
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force --no-interaction
```

Kalau tampilan berubah, bangun ulang `public/build` di laptop dan salin lagi. Reload Nginx tidak diperlukan untuk perubahan PHP.
