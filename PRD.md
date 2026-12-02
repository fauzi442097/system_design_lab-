# PRD — Laravel Distributed Session Lab
## Horizontal Scaling, Load Balancing & Shared Session

**Project Name:** Laravel System Design Lab  
**Project Type:** Local System Design Learning Environment  
**Primary Goal:** Memahami permasalahan session pada aplikasi Laravel yang berjalan di beberapa application server, kemudian menyelesaikannya menggunakan Redis.

---

# 1. Project Overview

Buat sebuah aplikasi Laravel sederhana menggunakan Docker Compose untuk mensimulasikan arsitektur aplikasi yang berjalan pada beberapa application server.

Pembelajaran dilakukan dalam dua fase utama:

**Phase 1 — Local Session**

Setiap application server menyimpan session pada filesystem masing-masing.

Tujuannya adalah membuktikan bahwa user yang login melalui App A belum tentu dikenali ketika request berikutnya diproses oleh App B.

**Phase 2 — Shared Session**

Mengubah session storage dari filesystem lokal menjadi Redis sebagai shared session storage.

Tujuannya adalah membuktikan bahwa App A dan App B dapat mengenali session yang sama karena keduanya menggunakan Redis yang sama.

**PENTING:**

Jangan langsung mengimplementasikan Redis pada awal project.

AI Agent wajib menyelesaikan Phase 1, menguji seluruh acceptance criteria, dan melaporkan hasilnya terlebih dahulu.

Setelah Phase 1 berhasil, hentikan implementasi dan tunggu persetujuan developer sebelum melanjutkan Phase 2.

Project ini ditujukan untuk pembelajaran System Design, bukan production application.

# 2. Technology Stack

Gunakan teknologi berikut:

| Technology | Purpose |
|---|---|
| PHP 8.3+ | Backend runtime |
| Laravel | Backend framework |
| Docker | Containerization |
| Docker Compose | Service orchestration |
| Nginx | Load balancer |
| PostgreSQL | Primary database |
| Redis | Shared session storage (Phase 2 only) |

Gunakan versi stabil yang kompatibel satu sama lain.

Jangan menambahkan teknologi lain tanpa alasan teknis yang jelas.

Tidak perlu menggunakan:

- Kubernetes
- Microservices
- Kafka
- RabbitMQ
- Elasticsearch
- Multiple databases
- Complex distributed architecture

# 3. Database Configuration

Gunakan PostgreSQL sebagai primary database.

Konfigurasi database:

| Configuration | Value |
|---|---|
| Database Name | system_design_lab |
| Database User | system_design_user |
| Database Password | Environment variable |
| Database Host | postgres |
| Database Port | 5432 |
| Database Driver | pgsql |

Gunakan environment variables:

```env
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=system_design_lab
DB_USERNAME=system_design_user
DB_PASSWORD=change_this_password
```

Ketentuan:

- Database dibuat otomatis ketika Docker Compose pertama kali dijalankan.
- Kedua Laravel instance menggunakan database PostgreSQL yang sama.
- Gunakan Docker volume untuk persistent database data.
- Jangan hardcode credential ke source code.
- Jangan commit file `.env`.
- Sediakan `.env.example`.

# 4. User Migration & Seeder

Gunakan migration Laravel standar untuk tabel `users`.

Minimal field:

- id
- name
- email (unique)
- password
- remember_token
- created_at
- updated_at

Buat:

`database/seeders/UserSeeder.php`

Akun demo:

| Field | Value |
|---|---|
| Name | System Design Admin |
| Email | admin@example.com |
| Password | password123 |

Ketentuan seeder:

- Gunakan `Hash::make()` untuk hashing password.
- Gunakan `updateOrCreate()` atau pendekatan idempotent lainnya.
- Gunakan email sebagai unique identifier.
- Seeder harus aman dijalankan berulang kali.
- Jangan menyimpan password plaintext di database.
- Akun demo harus dapat digunakan melalui kedua application server.

Contoh:

```php
User::updateOrCreate(
    ['email' => 'admin@example.com'],
    [
        'name' => 'System Design Admin',
        'password' => Hash::make('password123'),
    ]
);
```

Pastikan `DatabaseSeeder` memanggil `UserSeeder`.

Migration dan seeding dijalankan cukup satu kali:

```bash
docker compose exec app-a php artisan migrate --seed
```

Jangan menjalankan migration secara bersamaan dari kedua application server.

# 5. Initial Architecture — Phase 1

## Local Session Architecture

```text
                  Browser
                     |
                     v
              Nginx Load Balancer
                     |
              Round Robin Routing
                     |
             +-------+-------+
             |               |
             v               v
          App A            App B
          Laravel          Laravel
             |               |
             v               v
        Local Session    Local Session
        Storage A        Storage B
             |               |
             +-------+-------+
                     |
                     v
                 PostgreSQL
```

Ketentuan arsitektur:

- App A dan App B menggunakan source code Laravel yang sama.
- App A dan App B berjalan di container berbeda.
- Setiap container memiliki filesystem sendiri.
- Session disimpan menggunakan `SESSION_DRIVER=file`.
- Jangan menggunakan Redis untuk session, cache, atau alternatif penyimpanan session pada Phase 1.
- Jangan menggunakan sticky session.
- Jangan menggunakan shared volume untuk folder session.
- Kedua instance menggunakan PostgreSQL yang sama.
- Gunakan Nginx round-robin.

Pastikan filesystem session App A benar-benar terpisah dari App B.

Contohnya:

App A:
`storage/framework/sessions`

App B:
`storage/framework/sessions`

Kedua folder tersebut harus berada di filesystem container masing-masing, bukan shared volume.

# 6. Docker Requirements

Buat `docker-compose.yml` dengan service awal:

1. nginx
2. app-a
3. app-b
4. postgres

Redis baru ditambahkan pada Phase 2.

Ketentuan:

- App A dan App B menggunakan Docker image serta source code yang sama.
- Masing-masing Laravel instance berjalan pada port internal 8000.
- Nginx expose port 80 ke host.
- PostgreSQL hanya dapat diakses melalui Docker internal network.
- Redis hanya ditambahkan pada Phase 2.
- Gunakan Docker volume untuk persistent PostgreSQL data.
- Gunakan environment variables.
- Jangan hardcode secret atau password.
- Tambahkan healthcheck untuk PostgreSQL.
- Pastikan semua service dapat dijalankan menggunakan Docker Compose.

Gunakan `php artisan serve --host=0.0.0.0 --port=8000` untuk menjalankan Laravel di masing-masing container agar konfigurasi lab tetap sederhana.

Konfigurasi ini hanya untuk local learning environment, bukan rekomendasi production deployment.

# 7. Laravel Application Requirements

Buat aplikasi Laravel sederhana dengan fitur:

## 7.1 Authentication

Implementasikan:

- Login
- Logout
- Dashboard
- Current authenticated user
- Session management

Gunakan Laravel session authentication melalui web middleware.

Gunakan akun demo yang dibuat melalui UserSeeder.

Jangan membuat autentikasi custom jika fitur autentikasi Laravel standar sudah mencukupi.

## 7.2 Server Identification

Setiap application server memiliki identitas sendiri.

App A:

```env
APP_SERVER_ID=app-a
```

App B:

```env
APP_SERVER_ID=app-b
```

Identitas server harus dibaca dari environment variable, bukan di-hardcode di controller.

Pastikan setiap response dapat menunjukkan server yang memproses request.

## 7.3 Session Configuration — Phase 1

Gunakan:

```env
SESSION_DRIVER=file
SESSION_LIFETIME=120
```

Pastikan:

- App A dan App B memiliki konfigurasi session yang konsisten.
- APP_KEY sama pada kedua instance.
- Cookie name dan cookie domain sama.
- Browser mengirim cookie yang sama ketika request diarahkan ke App A atau App B.
- Tidak ada sticky session.

Jangan mengubah konfigurasi ini menjadi Redis sebelum Phase 1 selesai diuji.

# 8. Required Endpoints

## GET /

Buat dashboard sederhana yang menampilkan:

- Application status
- Current server instance
- Authentication status
- Email user jika sudah login
- Tombol login/logout
- Tombol refresh debug information

## POST /login

Memproses login menggunakan Laravel authentication.

## POST /logout

Memproses logout dan menghapus session sesuai mekanisme Laravel.

## GET /debug

Response JSON:

```json
{
  "server": "app-a",
  "authenticated": true,
  "user": "admin@example.com",
  "session_id": "masked-session-id",
  "timestamp": "ISO-8601"
}
```

Ketentuan:

- `server` menunjukkan instance yang memproses request.
- `authenticated` berasal dari Laravel Auth.
- `user` berisi email user atau null.
- Session ID hanya ditampilkan dalam bentuk masked.
- Jangan mengembalikan session cookie atau informasi sensitif.

## GET /health

Endpoint ringan untuk memeriksa kesehatan aplikasi.

Response:

```json
{
  "status": "ok",
  "server": "app-a"
}
```

Tidak perlu melakukan query database berat.

## GET /services

Endpoint untuk memeriksa konektivitas dependency.

Phase 1:
- PostgreSQL

Phase 2:
- PostgreSQL
- Redis

Tampilkan status masing-masing dependency tanpa menampilkan credential.

Gunakan timeout yang wajar agar endpoint tidak menggantung ketika dependency bermasalah.

# 9. Nginx Load Balancer

Konfigurasikan Nginx upstream:

- app-a:8000
- app-b:8000

Gunakan round-robin.

Ketentuan:

- Nginx menjadi entry point aplikasi.
- Browser hanya mengakses `http://localhost`.
- Request didistribusikan ke kedua Laravel instance.
- Jangan menggunakan sticky session.
- Tambahkan passive failure handling.
- Pastikan aplikasi tetap bisa diakses ketika salah satu upstream tidak tersedia.

## 9.1 Deterministic Testing

Buat endpoint khusus untuk local debugging yang dapat mengarahkan request langsung ke:

- App A
- App B

Contoh:

```text
http://localhost/debug/app-a
http://localhost/debug/app-b
```

Endpoint ini boleh dibuat menggunakan Nginx location khusus.

Tujuannya adalah memastikan developer dapat menguji session secara deterministik tanpa bergantung pada hasil round-robin.

Pastikan cookie name, domain, dan browser cookie tetap sama ketika mengakses kedua endpoint.

Endpoint khusus ini hanya untuk local learning dan tidak boleh menjadi fitur production.

# 10. Phase 1 Experiments — Local Session

Developer wajib melakukan eksperimen berikut.

## Scenario A — Login melalui App A

1. Jalankan seluruh container.
2. Buka `http://localhost`.
3. Login menggunakan akun demo.
4. Pastikan login berhasil.
5. Arahkan request `/debug` ke App A.
6. Pastikan `authenticated` bernilai true.
7. Periksa session file pada container App A.

Expected result:

Session dibuat dan disimpan pada filesystem App A.

## Scenario B — Request melalui App B

1. Jangan logout dari browser.
2. Gunakan browser dan cookie yang sama.
3. Arahkan request `/debug` ke App B.
4. Periksa response.

Expected result:

- App B menerima cookie dari browser.
- App B tidak menemukan session file yang dibuat App A.
- Authentication tidak dikenali.
- `authenticated` bernilai false.

Jangan menghapus cookie browser di antara kedua pengujian.

## Scenario C — Kembali ke App A

Arahkan request kembali ke App A.

Expected result:

User kembali dikenali karena session masih tersimpan di filesystem App A.

## Scenario D — Inspect Filesystem

Jalankan:

```bash
docker compose exec app-a ls -la storage/framework/sessions
```

Kemudian:

```bash
docker compose exec app-b ls -la storage/framework/sessions
```

Buktikan bahwa session file tidak dibagikan.

Dokumentasikan hasil pengujian.

# 11. Phase 1 Acceptance Criteria

Phase 1 hanya dianggap selesai jika:

- [ ] Docker Compose berjalan.
- [ ] PostgreSQL berjalan.
- [ ] Database `system_design_lab` berhasil dibuat.
- [ ] Migration berhasil dijalankan.
- [ ] UserSeeder berhasil membuat akun demo.
- [ ] Seeder dapat dijalankan berulang kali.
- [ ] Password tersimpan dalam bentuk hash.
- [ ] App A dan App B berjalan.
- [ ] Nginx dapat mengakses kedua application server.
- [ ] Nginx menggunakan round-robin.
- [ ] Login melalui App A berhasil.
- [ ] Session tersimpan lokal pada App A.
- [ ] Request ke App A mengenali user.
- [ ] Request ke App B tidak mengenali session App A.
- [ ] Request kembali ke App A mengenali user.
- [ ] Developer dapat memeriksa filesystem session kedua container.
- [ ] Tidak menggunakan Redis.
- [ ] Tidak menggunakan sticky session.
- [ ] Tidak menggunakan shared session volume.

**Jika seluruh kriteria terpenuhi, berhenti. Jangan lanjutkan ke Phase 2 sebelum developer menyetujuinya.**

# 12. Phase 2 — Redis Shared Session

Setelah developer menyetujui Phase 2, lakukan perubahan arsitektur.

## 12.1 New Architecture

```text
                  Browser
                     |
                     v
              Nginx Load Balancer
                     |
              Round Robin Routing
                     |
             +-------+-------+
             |               |
             v               v
          App A            App B
          Laravel          Laravel
             |               |
             +-------+-------+
                     |
                     v
                   Redis
                     |
                     v
                PostgreSQL
```

Redis menjadi shared session storage untuk kedua Laravel instance.

## 12.2 Docker Changes

Tambahkan service Redis ke Docker Compose.

Ketentuan:

- App A dan App B menggunakan Redis yang sama.
- Redis hanya dapat diakses melalui Docker internal network.
- Gunakan healthcheck Redis.
- Gunakan konfigurasi persistence yang sesuai untuk eksperimen recovery.
- Jangan expose port Redis secara publik.

## 12.3 Laravel Session Configuration

Ubah:

```env
SESSION_DRIVER=redis
SESSION_CONNECTION=session
SESSION_LIFETIME=120
```

Pastikan konfigurasi Redis connection sesuai dengan versi Laravel yang digunakan.

Kedua application server harus menggunakan:

- Redis host yang sama.
- Redis port yang sama.
- Redis database atau key prefix yang sesuai.
- APP_KEY yang sama.
- Session configuration yang konsisten.
- Cookie name dan domain yang sama.

Jangan menggunakan shared filesystem sebagai solusi.

## 12.4 Phase 2 Acceptance Criteria

- [ ] Redis berjalan.
- [ ] Kedua Laravel instance terhubung ke Redis.
- [ ] Login melalui App A berhasil.
- [ ] Request ke App B tetap mengenali user.
- [ ] Request ke App A tetap mengenali user.
- [ ] Session tidak bergantung pada local filesystem.
- [ ] Browser dan cookie yang sama digunakan untuk pengujian.
- [ ] Nginx tetap menggunakan round-robin.
- [ ] Tidak menggunakan sticky session.

# 13. Failure Simulation — Phase 2

Setelah shared session berhasil, lakukan eksperimen berikut.

## Scenario A — Redis Down

Jalankan:

```bash
docker compose stop redis
```

Lakukan request yang membutuhkan session.

Expected result:

- Request dapat gagal karena session dependency tidak tersedia.
- Amati error yang terjadi.
- Pastikan tidak ada fallback diam-diam ke file session lokal.

Kemudian jalankan:

```bash
docker compose start redis
```

Amati apakah session masih tersedia.

Jelaskan pengaruh Redis persistence, data loss, dan recovery terhadap session.

## Scenario B — App A Down

Jalankan:

```bash
docker compose stop app-a
```

Lakukan request melalui Nginx.

Expected result:

Request tetap dapat dilayani App B setelah Nginx mendeteksi App A tidak tersedia.

Session user tetap dikenali karena disimpan di Redis.

## Scenario C — PostgreSQL Down

Jalankan:

```bash
docker compose stop postgres
```

Lakukan request yang memerlukan database.

Expected result:

Request yang memerlukan database mengalami kegagalan secara terkendali.

Jelaskan perbedaan dampak PostgreSQL down dan Redis down.

## Scenario D — Horizontal Scaling

Sebagai eksperimen lanjutan, tambahkan App C.

Dokumentasikan perubahan yang diperlukan pada:

- Docker Compose
- Nginx upstream
- Environment variables

Pastikan App C menggunakan Redis dan PostgreSQL yang sama.

# 14. Logging & Observability

Tambahkan informasi berikut pada log aplikasi:

- Timestamp
- Server instance ID
- Request path
- HTTP status code

Jangan mencatat:

- Password
- Session cookie
- Credential
- Sensitive user information

Pastikan developer dapat mengamati log:

```bash
docker compose logs -f app-a
```

```bash
docker compose logs -f app-b
```

```bash
docker compose logs -f nginx
```

```bash
docker compose logs -f postgres
```

Pada Phase 2, tambahkan:

```bash
docker compose logs -f redis
```

# 15. Project Structure

Gunakan struktur Laravel standar.

Tambahkan:

```text
project/
├── app/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── UserSeeder.php
├── public/
├── resources/
├── routes/
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── app/
│       └── Dockerfile
├── docker-compose.yml
├── .env.example
├── .gitignore
└── README.md
```

Jangan memindahkan folder inti Laravel tanpa alasan teknis.

# 16. README Documentation

Buat README.md yang menjelaskan:

1. Project overview.
2. System architecture.
3. Prerequisites.
4. Cara menjalankan Docker Compose.
5. Cara menjalankan migration dan seeder.
6. Akun login demo.
7. Cara mengakses aplikasi.
8. Penjelasan masing-masing container.
9. Cara mengamati load balancing.
10. Cara menguji local session pada Phase 1.
11. Cara memeriksa filesystem session.
12. Perubahan arsitektur pada Phase 2.
13. Cara menguji Redis shared session.
14. Failure simulation.
15. Cara melihat log.
16. Cara menghentikan container.
17. Troubleshooting.

Sertakan command yang bisa langsung dijalankan.

# 17. AI Agent Implementation Instructions

Bertindak sebagai Senior Backend Engineer dan System Architect.

Prioritaskan pembelajaran konsep System Design daripada kompleksitas implementasi.

## General Rules

- Terapkan SOLID, DRY, dan KISS secara proporsional.
- Hindari overengineering.
- Jangan membuat abstraction yang tidak diperlukan.
- Jangan menambahkan dependency tanpa alasan.
- Jangan mengubah kebutuhan utama project.
- Gunakan konfigurasi yang konsisten.
- Jangan menyimpan credential ke Git.
- Pastikan seluruh eksperimen dapat direproduksi.

## Implementation Workflow

### Stage 1 — Project Setup

Buat Laravel project dan konfigurasi Docker Compose awal tanpa Redis.

### Stage 2 — Database

Buat PostgreSQL database `system_design_lab`.

Implementasikan migration dan UserSeeder.

Verifikasi akun demo dapat digunakan untuk login.

### Stage 3 — Multiple Application Servers

Jalankan dua instance Laravel:

- App A
- App B

Pastikan filesystem kedua container terpisah.

### Stage 4 — Authentication & Debugging

Implementasikan login, logout, dashboard, server identification, dan debug endpoint.

### Stage 5 — Load Balancer

Konfigurasikan Nginx round-robin dan endpoint pengujian langsung ke masing-masing application server.

### Stage 6 — Reproduce Local Session Problem

Lakukan eksperimen login melalui App A dan request melalui App B.

Buktikan bahwa session tidak dibagikan.

### Stage 7 — Phase 1 Verification

Uji seluruh Phase 1 Acceptance Criteria.

Buat laporan yang mencakup:

- Apa yang berhasil.
- Apa yang gagal.
- Bukti request dari App A.
- Bukti request dari App B.
- Bukti session filesystem.
- Penjelasan akar masalah.

**Setelah Stage 7, STOP. Jangan implementasikan Redis. Tunggu persetujuan developer.**

### Stage 8 — Redis Implementation

Hanya setelah mendapatkan persetujuan developer, tambahkan Redis sebagai shared session storage.

### Stage 9 — Phase 2 Verification

Uji seluruh Phase 2 Acceptance Criteria.

### Stage 10 — Failure Simulation

Lakukan eksperimen Redis down, App A down, PostgreSQL down, dan horizontal scaling.

### Stage 11 — Final Report

Berikan laporan perbandingan:

| Aspect | Phase 1 | Phase 2 |
|---|---|---|
| Session Driver | file | redis |
| Session Storage | Local filesystem | Shared Redis |
| App A login | Berhasil | Berhasil |
| App B membaca session App A | Gagal | Berhasil |
| Shared session | Tidak | Ya |
| Redis dependency | Tidak | Ya |

Jelaskan alasan teknis mengapa perubahan tersebut menyelesaikan masalah.

Jangan mengklaim acceptance criteria terpenuhi sebelum benar-benar diuji.

---

# 18. Final Learning Outcomes

Setelah project selesai, developer diharapkan memahami:

1. Mengapa local session bermasalah pada horizontal scaling.
2. Bagaimana load balancer mendistribusikan request.
3. Mengapa cookie browser tidak sama dengan session storage.
4. Mengapa dua application server perlu shared session storage.
5. Bagaimana Redis menyelesaikan masalah tersebut.
6. Mengapa Redis menjadi dependency penting.
7. Bagaimana dependency failure memengaruhi availability aplikasi.
8. Mengapa horizontal scaling membutuhkan arsitektur yang mempertimbangkan shared state.

**Prioritas utama: Developer harus mengalami masalah terlebih dahulu sebelum melihat solusinya.**