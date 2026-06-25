# Panduan Deploy Laravel Realtime Playground ke aaPanel via Git

Dokumen ini menjelaskan deploy project Laravel Realtime Playground ke VPS yang memakai aaPanel. Project ini memakai Laravel, MySQL, Redis, queue worker, Vite asset build, dan Laravel Reverb untuk WebSocket realtime.

Contoh path di panduan ini:

```bash
/www/wwwroot/realtime-playground
```

Ganti domain, path, nama database, user, dan branch sesuai server kamu.

## 1. Kebutuhan Server

Install dari aaPanel:

- Nginx atau Apache
- PHP 8.3 atau lebih baru
- MySQL atau MariaDB
- Redis
- Supervisor Manager
- Node.js Manager
- Git

Extension PHP yang perlu aktif:

- `fileinfo`
- `openssl`
- `pdo_mysql`
- `mbstring`
- `tokenizer`
- `xml`
- `ctype`
- `json`
- `curl`
- `zip`
- `redis`

Pastikan command ini tersedia di SSH:

```bash
php -v
composer -V
node -v
npm -v
git --version
redis-cli ping
```

Redis harus membalas:

```text
PONG
```

## 2. Buat Website di aaPanel

Di aaPanel:

1. Buka menu `Website`.
2. Klik `Add site`.
3. Isi domain, misalnya:

```text
task.example.com
```

4. Pilih PHP versi 8.3 atau lebih baru.
5. Buat root awal ke:

```text
/www/wwwroot/realtime-playground/public
```

Jika folder belum ada, tidak apa-apa. Nanti dibuat saat clone repo.

## 3. Clone Repository

Masuk SSH server:

```bash
cd /www/wwwroot
git clone git@github.com:USERNAME/realtime-playground.git realtime-playground
cd /www/wwwroot/realtime-playground
```

Jika memakai HTTPS:

```bash
git clone https://github.com/USERNAME/realtime-playground.git realtime-playground
```

Pilih branch production:

```bash
git checkout main
git pull origin main
```

## 4. Install Dependency PHP

```bash
cd /www/wwwroot/realtime-playground
composer install --no-dev --optimize-autoloader
```

Jika Composer kehabisan memory:

```bash
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader
```

## 5. Install dan Build Asset Frontend

```bash
npm ci
npm run build
```

Jika server kecil dan `npm ci` berat, build asset di lokal lalu commit hasil `public/build`. Namun cara yang lebih rapi tetap build di server atau pipeline CI.

## 6. Buat File `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```bash
nano .env
```

Contoh konfigurasi production:

```env
APP_NAME="Laravel Realtime Playground"
APP_ENV=production
APP_KEY=base64:ISI_DARI_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://task.example.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=realtime_playground
DB_USERNAME=realtime_user
DB_PASSWORD=password_database_yang_kuat

SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
CACHE_STORE=redis

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1
REDIS_PREFIX=realtime_playground_

CACHE_PREFIX=realtime_playground_cache_
SESSION_COOKIE=realtime_playground_session
REDIS_QUEUE=default
REDIS_QUEUE_CONNECTION=default

BROADCAST_CONNECTION=reverb

REVERB_APP_ID=realtime-app
REVERB_APP_KEY=ganti_dengan_key_panjang
REVERB_APP_SECRET=ganti_dengan_secret_panjang
REVERB_HOST=task.example.com
REVERB_PORT=8080
REVERB_SCHEME=https

VITE_APP_NAME="${APP_NAME}"
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

Catatan:

- Kalau akses lewat domain HTTPS, gunakan `REVERB_SCHEME=https`.
- Kalau Reverb tidak diproxy lewat Nginx SSL dan masih langsung port `8080`, browser HTTPS bisa memblokir WebSocket non-SSL. Lebih aman proxy Reverb lewat Nginx dengan SSL.
- Setelah mengubah `VITE_*`, wajib jalankan ulang `npm run build`.
- `REDIS_PREFIX` dan `CACHE_PREFIX` penting jika satu server Redis dipakai beberapa aplikasi.

## 6.1. Pengaturan Redis DB dan Prefix

Laravel memakai Redis untuk beberapa hal:

- Queue
- Cache
- Session
- Broadcast/Reverb scaling jika nanti diaktifkan

Minimal production yang aman:

```env
REDIS_DB=0
REDIS_CACHE_DB=1
REDIS_PREFIX=realtime_playground_
CACHE_PREFIX=realtime_playground_cache_
SESSION_COOKIE=realtime_playground_session
REDIS_QUEUE=default
REDIS_QUEUE_CONNECTION=default
```

Penjelasan:

- `REDIS_DB=0`: database Redis utama. Queue akan memakai ini secara default.
- `REDIS_CACHE_DB=1`: database Redis khusus cache Laravel.
- `REDIS_PREFIX`: prefix global untuk key Redis dari app ini.
- `CACHE_PREFIX`: prefix khusus cache agar tidak bentrok dengan app Laravel lain.
- `SESSION_COOKIE`: nama cookie session. Wajib dibedakan jika ada beberapa app Laravel di domain/subdomain berdekatan.
- `REDIS_QUEUE=default`: nama queue default.

Jika satu Redis dipakai banyak aplikasi, gunakan prefix yang unik per aplikasi:

```env
REDIS_PREFIX=nama_app_production_
CACHE_PREFIX=nama_app_production_cache_
SESSION_COOKIE=nama_app_production_session
```

Jika Redis server hanya dipakai project ini, nilai di atas sudah cukup.

Untuk environment staging dan production di Redis yang sama, bedakan prefix:

```env
# production
REDIS_PREFIX=realtime_playground_prod_
CACHE_PREFIX=realtime_playground_prod_cache_
SESSION_COOKIE=realtime_playground_prod_session

# staging
REDIS_PREFIX=realtime_playground_staging_
CACHE_PREFIX=realtime_playground_staging_cache_
SESSION_COOKIE=realtime_playground_staging_session
```

Setelah mengubah konfigurasi Redis:

```bash
php artisan optimize:clear
php artisan queue:restart
```

Restart juga Supervisor queue dan Reverb.

## 7. Buat Database

Di aaPanel:

1. Buka `Database`.
2. Buat database:

```text
realtime_playground
```

3. Buat user dan password.
4. Samakan nilai `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

Jalankan migrasi:

```bash
php artisan migrate --force
```

## 8. Permission Folder Laravel

Nginx/PHP aaPanel biasanya berjalan sebagai user `www`.

```bash
cd /www/wwwroot/realtime-playground
chown -R www:www storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

Jika masih ada error permission:

```bash
find storage bootstrap/cache -type d -exec chmod 775 {} \;
find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

Jangan beri permission `777` kecuali hanya sementara untuk debugging.

## 9. Konfigurasi Website Root

Pastikan root website mengarah ke folder `public`:

```text
/www/wwwroot/realtime-playground/public
```

Untuk Nginx, konfigurasi dasar:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

Pastikan tidak mengarah ke root project, karena file `.env` tidak boleh terbuka dari web.

## 10. Konfigurasi Reverb WebSocket

Ada dua pilihan.

### Opsi A: Reverb Langsung Port 8080

Pastikan firewall/security group membuka port:

```text
8080/tcp
```

Jalankan Reverb:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Untuk production, jalankan lewat Supervisor. Jangan dibiarkan manual di terminal.

### Opsi B: Reverb Diproxy Nginx dengan SSL

Ini lebih direkomendasikan untuk HTTPS.

Tambahkan blok Nginx di website config aaPanel:

```nginx
location /app {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Scheme $scheme;
    proxy_set_header SERVER_PORT $server_port;
    proxy_set_header REMOTE_ADDR $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";

    proxy_pass http://127.0.0.1:8080;
}
```

Dengan proxy ini, `.env` tetap:

```env
REVERB_HOST=task.example.com
REVERB_PORT=443
REVERB_SCHEME=https
```

Namun server Reverb tetap listen lokal:

```bash
php artisan reverb:start --host=127.0.0.1 --port=8080
```

Setelah mengubah `VITE_REVERB_*`, rebuild:

```bash
npm run build
php artisan optimize:clear
```

## 11. Supervisor untuk Queue Worker

Di aaPanel, buka `Supervisor Manager`, buat program baru.

Nama:

```text
realtime-playground-queue
```

Working directory:

```text
/www/wwwroot/realtime-playground
```

Command:

```bash
php /www/wwwroot/realtime-playground/artisan queue:work redis --queue=activity,default --sleep=1 --tries=3 --timeout=90
```

User:

```text
www
```

Process count:

```text
1
```

Aktifkan autostart dan autorestart.

Kenapa queue harus menyertakan `default`?

- Event broadcast Reverb masuk queue `default`.
- Job activity log masuk queue `activity`.

Kalau hanya menjalankan `activity`, event realtime tidak terkirim.

## 12. Supervisor untuk Reverb

Buat program Supervisor kedua.

Nama:

```text
realtime-playground-reverb
```

Working directory:

```text
/www/wwwroot/realtime-playground
```

Jika memakai proxy Nginx:

```bash
php /www/wwwroot/realtime-playground/artisan reverb:start --host=127.0.0.1 --port=8080
```

Jika memakai port langsung:

```bash
php /www/wwwroot/realtime-playground/artisan reverb:start --host=0.0.0.0 --port=8080
```

User:

```text
www
```

Process count:

```text
1
```

Aktifkan autostart dan autorestart.

## 13. Cron Scheduler Laravel

Di aaPanel, buka `Cron`.

Tambahkan cron setiap menit:

```bash
cd /www/wwwroot/realtime-playground && php artisan schedule:run >> /dev/null 2>&1
```

Untuk project saat ini scheduler belum wajib, tapi ini pola standar Laravel agar siap untuk fitur lanjutan.

## 14. Optimize Production

Setelah `.env`, migrasi, dan build selesai:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jika setelah update deploy ada error aneh, jalankan:

```bash
php artisan optimize:clear
```

Lalu cache ulang.

## 15. Deploy Update dari Git

Untuk update berikutnya:

```bash
cd /www/wwwroot/realtime-playground
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Restart Supervisor:

- `realtime-playground-queue`
- `realtime-playground-reverb`

Jika aaPanel menyediakan tombol restart di Supervisor Manager, gunakan itu.

## 16. Checklist Testing Setelah Deploy

Cek halaman:

```text
https://task.example.com
```

Cek login/register.

Cek task:

1. Login di browser A.
2. Login akun yang sama di browser B atau incognito.
3. Buka dashboard di dua browser.
4. Buat task dari browser A.
5. Browser B harus update tanpa refresh.

Cek queue:

```bash
php artisan queue:failed
```

Cek Redis:

```bash
redis-cli ping
```

Cek key Redis milik app:

```bash
redis-cli
```

Di dalam prompt Redis:

```redis
SELECT 0
KEYS realtime_playground_*
SELECT 1
KEYS realtime_playground_cache_*
```

Untuk server production yang ramai, hindari `KEYS *` karena bisa berat. Pakai `SCAN`:

```redis
SCAN 0 MATCH realtime_playground_* COUNT 100
```

Cek log:

```bash
tail -f storage/logs/laravel.log
```

## 17. Troubleshooting

### 500 Permission Denied

Jalankan:

```bash
chown -R www:www storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
php artisan optimize:clear
```

### Realtime Tidak Jalan

Cek worker:

```bash
php artisan queue:work redis --queue=activity,default
```

Cek Reverb:

```bash
php artisan reverb:start --host=127.0.0.1 --port=8080
```

Cek browser console. Jika ada error WebSocket, periksa:

- `REVERB_HOST`
- `REVERB_PORT`
- `REVERB_SCHEME`
- `VITE_REVERB_HOST`
- `VITE_REVERB_PORT`
- `VITE_REVERB_SCHEME`
- `REDIS_PREFIX`
- `REDIS_DB`
- `REDIS_CACHE_DB`
- Nginx proxy `/app`
- firewall port `8080` jika tidak memakai proxy

Setiap mengubah `VITE_*`, jalankan:

```bash
npm run build
php artisan optimize:clear
```

### Dashboard Baru Update Setelah Refresh

Pastikan asset terbaru sudah dipakai:

```bash
npm run build
php artisan optimize:clear
```

Hard refresh browser.

### Activity Log Tidak Muncul

Pastikan worker queue berjalan dengan queue `activity`:

```bash
php artisan queue:work redis --queue=activity,default
```

### Broadcast Event Tidak Terkirim

Pastikan worker queue juga memproses `default`:

```bash
php artisan queue:work redis --queue=activity,default
```

Pastikan `.env`:

```env
BROADCAST_CONNECTION=reverb
QUEUE_CONNECTION=redis
REDIS_DB=0
REDIS_PREFIX=realtime_playground_
```

### Mixed Content WebSocket

Jika website memakai HTTPS tapi WebSocket memakai `ws://`, browser akan memblokir koneksi.

Gunakan:

```env
REVERB_SCHEME=https
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

Dan proxy Reverb lewat Nginx/SSL.

## 18. File Penting Project Ini

- `.env`: konfigurasi production
- `config/reverb.php`: konfigurasi Reverb
- `config/broadcasting.php`: driver broadcast
- `routes/channels.php`: authorization private channel
- `app/Events/TaskCreated.php`
- `app/Events/TaskUpdated.php`
- `app/Events/TaskDeleted.php`
- `app/Events/TaskStatusChanged.php`
- `app/Jobs/WriteTaskActivityLog.php`
- `resources/js/app.js`: listener realtime dashboard
- `resources/views/dashboard.blade.php`: dashboard realtime

## 19. Catatan Keamanan

- Jangan commit `.env`.
- Gunakan `APP_DEBUG=false` di production.
- Root website harus ke folder `public`.
- Pakai HTTPS.
- Batasi akses database hanya dari localhost.
- Gunakan password database yang kuat.
- Jangan membuka port Redis ke publik.
- Jika membuka port Reverb langsung, batasi firewall hanya sesuai kebutuhan.
