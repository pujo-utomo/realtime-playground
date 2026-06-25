# Laravel Realtime Playground

Aplikasi uji coba Laravel sederhana untuk mempraktikkan login, database, Redis, queue, cache, dan WebSocket dalam satu proyek kecil.

## Tujuan

Membuat aplikasi **Realtime Task Board** yang memungkinkan pengguna login, membuat dan mengelola task, serta melihat perubahan task secara langsung tanpa refresh halaman.

Aplikasi ini dirancang sebagai proyek latihan, bukan sebagai aplikasi produksi penuh. Fokusnya adalah memahami alur data dari request pengguna hingga database, cache Redis, queue, dan broadcast WebSocket.

## Stack yang Digunakan

- Laravel 13
- Blade + Livewire
- MySQL atau PostgreSQL
- Redis
- Laravel Reverb
- Laravel Echo
- Laravel Horizon
- Laravel Sail atau Docker untuk lingkungan pengembangan

## Fitur Utama

### 1. Autentikasi Pengguna

- Registrasi pengguna
- Login
- Logout
- Halaman profil sederhana
- Proteksi halaman dashboard dengan middleware `auth`

### 2. Manajemen Task

Setiap pengguna dapat:

- Membuat task
- Melihat daftar task
- Mengubah task
- Menghapus task
- Menandai task selesai
- Mengubah status task menjadi `todo`, `doing`, atau `done`

Field task:

- Judul
- Deskripsi singkat
- Status
- Prioritas
- Pembuat task
- Waktu dibuat
- Waktu diperbarui

### 3. Dashboard

Dashboard menampilkan:

- Jumlah task `todo`
- Jumlah task `doing`
- Jumlah task `done`
- Daftar task terbaru
- Aktivitas terbaru pengguna

Ringkasan dashboard dapat menggunakan Redis cache agar tidak selalu menghitung ulang dari database.

### 4. Realtime Update dengan WebSocket

Ketika task dibuat, diperbarui, atau dihapus:

1. Data task disimpan ke database.
2. Laravel menjalankan event.
3. Event dibroadcast melalui Laravel Reverb.
4. Browser pengguna lain yang sedang membuka dashboard menerima event.
5. Daftar task diperbarui tanpa refresh halaman.

Contoh event:

- `TaskCreated`
- `TaskUpdated`
- `TaskDeleted`
- `TaskStatusChanged`

### 5. Queue Redis

Beberapa proses tidak perlu dijalankan langsung dalam request pengguna, misalnya:

- Menulis activity log
- Mengirim notifikasi
- Memproses laporan sederhana
- Simulasi proses berat
- Membersihkan atau memperbarui cache

Contoh job:

- `WriteTaskActivityLog`
- `SendTaskNotification`
- `RefreshDashboardCache`

### 6. Monitoring Queue

Laravel Horizon digunakan untuk memantau queue Redis, termasuk:

- Job yang menunggu
- Job berhasil
- Job gagal
- Retry job
- Durasi proses job
- Throughput worker

## Alur Sistem

```text
Pengguna login
    ↓
Membuat atau mengubah task
    ↓
Task disimpan ke database
    ↓
Event task dipancarkan
    ↓
WebSocket mengirim update ke browser lain
    ↓
Job activity log masuk Redis queue
    ↓
Worker memproses job
    ↓
Cache dashboard diperbarui atau dihapus
```

## Struktur Database

### Tabel `users`

```text
id
name
email
password
timestamps
```

### Tabel `tasks`

```text
id
user_id
title
description
status
priority
timestamps
```

### Tabel `activity_logs`

```text
id
user_id
task_id
action
metadata
created_at
```

## Struktur Folder yang Disarankan

```text
app/
├── Events/
│   ├── TaskCreated.php
│   ├── TaskUpdated.php
│   ├── TaskDeleted.php
│   └── TaskStatusChanged.php
│
├── Jobs/
│   ├── WriteTaskActivityLog.php
│   ├── SendTaskNotification.php
│   └── RefreshDashboardCache.php
│
├── Livewire/
│   ├── Dashboard.php
│   ├── TaskForm.php
│   ├── TaskList.php
│   └── TaskActivity.php
│
├── Models/
│   ├── Task.php
│   └── ActivityLog.php
│
├── Services/
│   └── DashboardCacheService.php
│
└── Http/
    └── Controllers/
```

## Konfigurasi `.env`

```env
APP_NAME="Laravel Realtime Playground"
APP_ENV=local
APP_DEBUG=true

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

BROADCAST_CONNECTION=reverb

REVERB_APP_ID=local-app
REVERB_APP_KEY=local-key
REVERB_APP_SECRET=local-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

## Tahapan Pengerjaan

### Tahap 1 — Membuat Proyek dan Login

1. Buat proyek Laravel baru.
2. Install starter kit Livewire.
3. Jalankan migrasi default.
4. Pastikan register, login, dan logout berjalan.

### Tahap 2 — CRUD Task

1. Buat migration dan model `Task`.
2. Buat relasi task dengan user.
3. Buat halaman daftar task.
4. Buat form tambah dan ubah task.
5. Tambahkan validasi.
6. Tambahkan filter status dan prioritas.

### Tahap 3 — Activity Log

1. Buat model dan tabel `ActivityLog`.
2. Catat aktivitas saat task dibuat, diubah, atau dihapus.
3. Awalnya pencatatan dapat dibuat langsung.
4. Setelah itu pindahkan pencatatan ke queue Redis.

### Tahap 4 — Redis Cache

1. Cache ringkasan dashboard.
2. Cache daftar task terbaru.
3. Hapus atau perbarui cache setiap ada perubahan task.
4. Bandingkan respons dashboard sebelum dan sesudah cache aktif.

### Tahap 5 — Queue Redis

1. Atur `QUEUE_CONNECTION=redis`.
2. Buat job `WriteTaskActivityLog`.
3. Dispatch job setiap task berubah.
4. Jalankan worker queue.
5. Buat job gagal secara sengaja untuk mencoba retry.

### Tahap 6 — WebSocket dengan Reverb

1. Install broadcasting Laravel dan Reverb.
2. Buat event `TaskCreated` dan `TaskUpdated`.
3. Implementasikan broadcasting.
4. Konfigurasi Laravel Echo di frontend.
5. Dengarkan event pada halaman dashboard.
6. Perbarui daftar task secara realtime.

### Tahap 7 — Horizon

1. Install Laravel Horizon.
2. Jalankan Horizon.
3. Amati job Redis dari dashboard Horizon.
4. Uji job sukses, gagal, retry, dan timeout.

## Perintah Awal

```bash
laravel new realtime-playground
cd realtime-playground

php artisan starter-kit:install livewire
php artisan migrate

php artisan install:broadcasting
php artisan horizon:install

npm install
npm run dev
```

Menjalankan service saat development:

```bash
php artisan reverb:start
php artisan queue:work redis
php artisan horizon
```

Jika memakai Laravel Sail:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

## Skenario Uji Coba

### Uji Database

1. Login.
2. Tambahkan task.
3. Periksa data pada tabel `tasks`.
4. Ubah status task.
5. Pastikan `updated_at` berubah.

### Uji Redis Cache

1. Buka dashboard.
2. Periksa key Redis.
3. Refresh dashboard beberapa kali.
4. Tambahkan task baru.
5. Pastikan cache dashboard diperbarui atau dihapus.

### Uji Queue

1. Tambahkan task.
2. Pastikan job masuk ke Redis.
3. Jalankan worker.
4. Pastikan activity log terbentuk.
5. Sengaja buat job gagal untuk mencoba retry.

### Uji WebSocket

1. Login pada dua browser atau mode incognito.
2. Buka dashboard pada kedua browser.
3. Tambahkan task dari browser pertama.
4. Pastikan browser kedua menampilkan task baru tanpa refresh.
5. Ubah status task dan pastikan perubahan tampil realtime.

## Pengembangan Lanjutan

Setelah versi dasar selesai, fitur berikut dapat ditambahkan:

- Task bersama untuk beberapa pengguna
- Role admin dan user
- Notifikasi realtime
- Lampiran file pada task
- Komentar pada task
- Progress task berbasis background job
- Laporan task bulanan
- Scheduled command untuk membersihkan task lama
- Pengujian dengan Pest atau PHPUnit
- CI/CD sederhana

## Catatan

Untuk versi awal, hindari membuat fitur chat terlebih dahulu. Realtime task board lebih mudah dipahami karena perubahan datanya jelas: task dibuat, data masuk ke database, job masuk queue, cache berubah, dan browser lain menerima pembaruan lewat WebSocket.

Setelah alur dasar ini berhasil, aplikasi dapat dikembangkan menjadi eksperimen untuk notifikasi, pekerjaan latar belakang, dashboard realtime, dan sistem kolaborasi sederhana.
