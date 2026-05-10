# MonjourApp — Family Money Journal

MonjourApp adalah aplikasi pencatatan keuangan keluarga berbasis **Laravel 13 API** dan **Vue 3 SPA**. Aplikasi ini dibuat sebagai project belajar Laravel, tetapi strukturnya sudah mengikuti pola aplikasi production: autentikasi JWT, role keluarga, soft delete, laporan, export, upload file, rate limiter, dan dokumentasi API otomatis.

## Fitur Utama

- **Autentikasi JWT** untuk SPA/mobile/API client.
- **Vue 3 Single Page Application** dengan Vue Router, Pinia, Tailwind CSS, dan PrimeVue.
- **Manajemen keluarga** dengan invite code dan role anggota.
- **Role-based access**:
  - `admin`: akses penuh keluarga.
  - `member`: dapat mencatat transaksi.
  - `viewer`: hanya melihat data tertentu.
- **Wallet/dompet keluarga** dengan saldo, pin, budget bulanan, soft delete, restore, dan force delete.
- **Transaksi pemasukan/pengeluaran/transfer** dengan filter, bulk create, lampiran bukti, dan trash.
- **Transfer antar wallet** yang dicatat sebagai dua transaksi berpasangan.
- **Tag transaksi** untuk label fleksibel.
- **Recurring transaction** untuk template transaksi berulang.
- **Bill reminder** untuk pengingat tagihan.
- **Dashboard & laporan** termasuk export CSV/PDF.
- **Activity log** untuk riwayat aktivitas keluarga.
- **In-app notification** dan unread counter.
- **User preferences**: avatar, locale, timezone, theme, dan dashboard widgets.
- **API documentation otomatis** via Scramble di `/docs/api`.

## Tech Stack

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13 |
| Bahasa | PHP 8.4+ direkomendasikan untuk dependency saat ini |
| Database | MySQL/MariaDB untuk production, SQLite hanya untuk development lokal |
| Auth API | `php-open-source-saver/jwt-auth` |
| API Docs | Scramble |
| Frontend | Vue 3, Vue Router, Pinia |
| UI | Tailwind CSS, PrimeVue, PrimeIcons |
| Build Tool | Vite |
| Export PDF | `barryvdh/laravel-dompdf` |
| Testing | PHPUnit 12 |

## Arsitektur Singkat

```text
Browser
  ↓
Vue 3 SPA
  ↓ Axios: /api/v1 + Authorization: Bearer <token>
Laravel API
  ↓
JWT Guard auth:api
  ↓
MySQL Database
```

### Hal penting di project ini

- **User memakai UUID sebagai primary key**, bukan auto increment integer.
- Semua relasi ke user harus memakai UUID, misalnya `foreignUuid('user_id')`.
- API memakai format response konsisten:

```json
{
  "status": "success|error",
  "message": "Pesan response",
  "data": {}
}
```

- Error API dikembalikan sebagai JSON, bukan redirect HTML.
- Frontend memakai catch-all route Laravel agar refresh halaman SPA tidak 404.

## Struktur Folder Penting

```text
app/
  Http/
    Controllers/Api/      Controller REST API
    Middleware/           Middleware family, role, dan user preferences
    Requests/Api/         Form Request validasi API
  Models/                 Model Eloquent aplikasi
  Providers/              AppServiceProvider, Scramble, rate limiter

routes/
  api.php                 Endpoint auth lama dengan prefix /api
  api_v1.php              Endpoint utama MonjourApp dengan prefix /api/v1
  web.php                 Catch-all route untuk Vue SPA

resources/
  js/                     Source Vue SPA
  css/                    Source CSS/Tailwind
  views/spa.blade.php     Root HTML untuk Vue SPA

config/
  auth.php                Guard web dan api/jwt
  jwt.php                 Konfigurasi JWT
  scramble.php            Konfigurasi API docs

database/
  migrations/             Struktur database
  seeders/                Seeder Laravel
  factories/              Factory untuk testing/data dummy
```

## Requirements Lokal

Pastikan environment lokal/VPS memiliki:

- PHP 8.4+ beserta extension umum Laravel: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- Composer.
- Node.js dan npm.
- MySQL/MariaDB.
- Web server Nginx/Apache untuk production.

## Instalasi Development Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Edit `.env` sesuai database lokal:

```env
APP_NAME=MonjourApp
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravelnew
DB_USERNAME=root
DB_PASSWORD=

JWT_SECRET=isi_dari_php_artisan_jwt_secret
```

Jalankan migrasi:

```bash
php artisan migrate
php artisan storage:link
```

Jalankan aplikasi:

```bash
composer dev
```

Atau jalankan terpisah:

```bash
php artisan serve
npm run dev
```

Buka aplikasi di:

```text
http://localhost:8000
```

## Build Frontend

Untuk build asset production:

```bash
npm run build
```

Hasil build ada di `public/build`, tetapi folder ini tidak masuk Git karena bisa dibuat ulang di server.

## Dokumentasi API

Scramble akan membuat dokumentasi otomatis dari route, controller, PHPDoc, dan validasi.

```text
/docs/api
```

Untuk endpoint protected, gunakan tombol authorize dan isi token JWT dengan format Bearer token.

## Autentikasi API

Base URL utama API:

```text
/api/v1
```

Header untuk endpoint protected:

```http
Authorization: Bearer <jwt_token>
Accept: application/json
```

Endpoint auth utama:

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| POST | `/api/v1/auth/register` | Public | Daftar user, buat family, dan dapat token |
| POST | `/api/v1/auth/login` | Public | Login dan dapat token |
| POST | `/api/v1/auth/logout` | JWT | Logout dan invalidate token |
| POST | `/api/v1/auth/refresh` | JWT | Refresh token |
| GET | `/api/v1/auth/me` | JWT | Data user login + family |

Contoh login:

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"password"}'
```

Contoh request protected:

```bash
curl http://localhost:8000/api/v1/auth/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN_DARI_LOGIN"
```

## Ringkasan Endpoint API v1

| Modul | Endpoint utama |
|---|---|
| Auth | `/api/v1/auth/*` |
| Profile | `/api/v1/profile`, `/profile/avatar`, `/profile/password` |
| Family | `/api/v1/family`, `/family/create`, `/family/join`, `/family/members/*` |
| Role Request | `/api/v1/family/role-requests/*` |
| Dashboard | `/api/v1/dashboard/summary` |
| Dashboard Widget | `/api/v1/dashboard-widgets` |
| Wallet | `/api/v1/wallets/*` |
| Wallet Budget | `/api/v1/wallets/{id}/budgets/*` |
| Transaction | `/api/v1/transactions/*` |
| Transaction Attachment | `/api/v1/transactions/{id}/attachments/*` |
| Transfer | `/api/v1/transfers/*` |
| Tag | `/api/v1/tags/*` |
| Recurring Transaction | `/api/v1/recurring-transactions/*` |
| Bill Reminder | `/api/v1/bill-reminders/*` |
| Report | `/api/v1/reports`, `/reports/export-csv`, `/reports/export-pdf` |
| Trash | `/api/v1/trash`, `/trash/expired` |
| Activity Log | `/api/v1/activity-logs` |
| Notification | `/api/v1/notifications/*` |

## Halaman Frontend SPA

| URL | Keterangan |
|---|---|
| `/login` | Login |
| `/register` | Register |
| `/dashboard` | Dashboard |
| `/wallets` | Daftar wallet |
| `/transactions` | Daftar transaksi |
| `/recurring` | Transaksi berulang |
| `/bill-reminders` | Pengingat tagihan |
| `/notifications` | Notifikasi |
| `/family` | Keluarga dan anggota |
| `/reports` | Laporan |
| `/settings` | Pengaturan |
| `/profile` | Profil user |
| `/trash` | Data soft deleted |
| `/activity-log` | Riwayat aktivitas |

## Rate Limiter

| Limiter | Batas | Dipakai untuk |
|---|---:|---|
| `auth` | 5 request/menit/IP | Login dan register |
| `api` | 60 request/menit/user | API protected umum |
| `upload` | 30 request/menit/user | Upload avatar/lampiran |
| `export` | 10 request/menit/user | Export CSV/PDF |

## Testing

Jalankan test:

```bash
php artisan test
```

Atau lewat composer:

```bash
composer test
```

## Catatan Git dan File Rahasia

File yang tidak boleh masuk repository:

- `.env`
- `.env.production`
- `vendor/`
- `node_modules/`
- `public/build/`
- `public/storage`
- `storage/logs/*`
- `storage/framework/*`
- `database/*.sqlite*`
- `.claude/settings.local.json`
- Catatan belajar `.md` selain `README.md`

`README.md` adalah satu-satunya file Markdown yang memang disiapkan untuk dokumentasi repository.

## Deploy ke VPS dengan Docker

Project ini sudah dilengkapi konfigurasi Docker production:

| File | Fungsi |
|---|---|
| `Dockerfile` | Build image Laravel + Vue asset + PHP-FPM + Nginx |
| `docker-compose.yml` | Menjalankan service `app`, `queue`, dan `scheduler` |
| `.dockerignore` | Mencegah file lokal/secret ikut masuk image |
| `docker/nginx/default.conf` | Konfigurasi Nginx untuk Laravel API dan Vue SPA |
| `docker/php/production.ini` | Konfigurasi PHP production dan OPcache |
| `docker/supervisor/supervisord.conf` | Menjalankan Nginx dan PHP-FPM dalam container web |
| `docker/entrypoint.sh` | Menyiapkan permission, storage link, dan opsi migrate/cache |

> MySQL tidak dibuat di compose ini karena diasumsikan container MySQL sudah ada di VPS.

### 1. Siapkan network Docker untuk koneksi ke MySQL

Cek nama container MySQL:

```bash
docker ps
```

Jika container MySQL belum berada di network khusus yang bisa diakses app, buat network baru dan hubungkan MySQL ke network tersebut:

```bash
docker network create monjour-shared
docker network connect monjour-shared NAMA_CONTAINER_MYSQL
```

Nanti di `.env`, gunakan:

```env
DOCKER_NETWORK=monjour-shared
DB_HOST=NAMA_CONTAINER_MYSQL
```

Penting: `DB_HOST` di dalam Docker **bukan** `127.0.0.1`, tetapi nama container MySQL atau network alias MySQL.

### 2. Clone repository di VPS

```bash
cd /var/www
git clone <url-repository-gitlab> monjourapp
cd monjourapp
cp .env.example .env
```

### 3. Edit `.env` production

Contoh minimal:

```env
APP_NAME=MonjourApp
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-kamu.com
APP_PORT=8080
DOCKER_NETWORK=monjour-shared

DB_CONNECTION=mysql
DB_HOST=NAMA_CONTAINER_MYSQL
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

JWT_SECRET=
```

`APP_KEY` dan `JWT_SECRET` boleh dikosongkan dulu karena akan dibuat lewat artisan di dalam container.

### 4. Build image dan generate secret

```bash
docker compose build
docker compose run --rm app php artisan key:generate --force
docker compose run --rm app php artisan jwt:secret --force
```

### 5. Jalankan app dan migrasi database

```bash
docker compose up -d app
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan view:cache
docker compose up -d queue scheduler
```

Cek status container:

```bash
docker compose ps
docker compose logs -f app
```

Aplikasi akan listen di port host sesuai `APP_PORT`, default:

```text
http://IP-VPS:8080
```

Jika memakai reverse proxy seperti Nginx Proxy Manager, Traefik, atau Nginx host, arahkan domain ke port tersebut.

### 6. Command Docker yang sering dipakai

```bash
# Lihat log semua service
docker compose logs -f

# Lihat log app saja
docker compose logs -f app

# Jalankan artisan
docker compose exec app php artisan route:list
docker compose exec app php artisan optimize:clear

# Jalankan migration baru setelah pull update
docker compose exec app php artisan migrate --force

# Rebuild setelah ada update kode
git pull
docker compose build
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan view:cache

# Stop container
docker compose down
```

### 7. Opsi otomatis migration/cache

`docker/entrypoint.sh` mendukung environment berikut jika ingin otomatis saat container start. `RUN_OPTIMIZE` menjalankan `config:cache` dan `view:cache`, bukan `route:cache`, karena `routes/web.php` memakai closure untuk SPA catch-all.

```env
RUN_MIGRATIONS=true
RUN_OPTIMIZE=true
```

Namun untuk production, lebih aman menjalankan migration manual agar perubahan database tetap terkontrol.

## Command Penting

```bash
composer dev              # Jalankan server, queue, log, dan Vite bersamaan
php artisan serve         # Server Laravel lokal
npm run dev               # Vite development server
npm run build             # Build asset production
php artisan migrate       # Jalankan migration
php artisan migrate:fresh # Reset database dan migrate ulang
php artisan test          # Jalankan test
php artisan route:list    # Lihat daftar route
php artisan config:clear  # Clear cache config
php artisan optimize:clear # Clear semua cache Laravel
```

## License

Project ini menggunakan lisensi MIT mengikuti skeleton Laravel.
