# Laravel Distributed Session Lab

Local System Design learning environment demonstrating **horizontal scaling**, **round-robin load balancing**, **local session pitfalls (Phase 1)**, and **Redis shared session storage (Phase 2)**.

---

## 1. Project Overview

This lab runs two identical Laravel application containers (`app-a` and `app-b`) behind an Nginx load balancer (`nginx`), sharing a single PostgreSQL database (`postgres`).

- **Phase 1 — Local Session (`SESSION_DRIVER=file`)**: Each container stores sessions in its own local filesystem (`storage/framework/sessions`). Logging in via App A is **not** recognized by App B.
- **Phase 2 — Shared Session (`SESSION_DRIVER=redis`)**: Both containers store and read sessions from a shared Redis instance (implemented only after Phase 1 verification & approval).

---

## 2. System Architecture (Phase 1)

```text
                  Browser
                     |
                     v
              Nginx Load Balancer (:80)
                     |
              Round Robin Routing
                     |
             +-------+-------+
             |               |
             v               v
          App A            App B
        (Laravel)        (Laravel)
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

---

## 3. Prerequisites

- Docker & Docker Compose v2+
- Port `80` available on `localhost`
- Git / curl (optional, for CLI verification)

---

## 4. Running Docker Compose

1. Copy `.env.example` to `.env` (if not already present) and ensure `APP_KEY` is set:
   ```bash
   cp .env.example .env
   ```
2. Build and start all services:
   ```bash
   docker compose up -d --build
   ```
3. Check running containers:
   ```bash
   docker compose ps
   ```

---

## 5. Running Migration and Seeder

Run migrations and seeders **once** from `app-a` (do not run concurrently on both containers):

```bash
docker compose exec app-a php artisan migrate --seed
```

To verify idempotency of `UserSeeder`, you may run it again safely:

```bash
docker compose exec app-a php artisan db:seed --class=UserSeeder
```

---

## 6. Demo Login Account

| Field | Value |
|---|---|
| Name | System Design Admin |
| Email | `admin@example.com` |
| Password | `password123` |

---

## 7. Accessing the Application

- Dashboard: `http://localhost/`
- Round-robin Debug JSON: `http://localhost/debug`
- Deterministic App A Debug: `http://localhost/debug/app-a`
- Deterministic App B Debug: `http://localhost/debug/app-b`
- Health check: `http://localhost/health`
- Service connectivity: `http://localhost/services`

---

## 8. Container Descriptions

| Service | Purpose |
|---|---|
| `nginx` | Reverse proxy and round-robin load balancer on port `80` |
| `app-a` | Laravel instance 1 (`APP_SERVER_ID=app-a`, internal port `8000`) |
| `app-b` | Laravel instance 2 (`APP_SERVER_ID=app-b`, internal port `8000`) |
| `postgres` | PostgreSQL 16 database (`system_design_lab`, internal network only) |

---

## 9. Observing Load Balancing

Repeatedly call `/health` or `/debug` through Nginx:

```bash
curl -s http://localhost/health
curl -s http://localhost/health
```

You will observe `server` alternating between `"app-a"` and `"app-b"`.

---

## 10. Testing Local Session (Phase 1)

1. Log in through App A (e.g., via `http://localhost/app-a/` or saving cookies with `curl`):
   - `GET /debug/app-a` returns `"authenticated": true` and `"user": "admin@example.com"`.
2. Send a request to App B using the **same browser/cookie**:
   - `GET /debug/app-b` returns `"authenticated": false` and `"user": null`.
3. Send a request back to App A using the **same browser/cookie**:
   - `GET /debug/app-a` returns `"authenticated": true` again.

---

## 11. Inspecting Session Filesystem

Check the session directory inside each container:

```bash
docker compose exec app-a ls -la storage/framework/sessions
docker compose exec app-b ls -la storage/framework/sessions
```

Each container maintains its own isolated filesystem; session files created in `app-a` do not exist in `app-b`.

---

## 12. Architecture Changes in Phase 2

In Phase 2, **Redis (`redis:7-alpine`)** is added as shared session storage:
- `SESSION_DRIVER=redis`
- `SESSION_CONNECTION=session` (Redis DB `2` in `config/database.php`)
- `redis` runs with AOF persistence (`--appendonly yes`) and volume `redis_data`, accessible only on the internal Docker network `lab_network`.

```text
                  Browser
                     |
                     v
              Nginx Load Balancer (:80)
                     |
              Round Robin Routing
                     |
             +-------+-------+
             |               |
             v               v
          App A            App B
        (Laravel)        (Laravel)
             |               |
             +-------+-------+
                     |
                     v
                   Redis (Shared Session)
                     |
                     v
                 PostgreSQL
```

---

## 13. Testing Redis Shared Session (Phase 2)

1. Login via `http://localhost/login` (`admin@example.com` / `password123`).
2. Test both servers with the **same browser/cookie**:
   - `http://localhost/debug/app-a` -> `"authenticated": true`
   - `http://localhost/debug/app-b` -> `"authenticated": true`
3. Refresh `http://localhost/` repeatedly: both `app-a` and `app-b` render the Authenticated Dashboard without logging you out.
4. Inspect Redis keys:
   ```bash
   docker compose exec redis redis-cli -n 2 KEYS "*"
   ```

---

## 14. Failure Simulation & Horizontal Scaling (Phase 2)

- **Scenario A — Redis Down & Recovery**:
  ```bash
  docker compose stop redis
  # Session-dependent requests fail (no silent fallback to local file)
  docker compose start redis
  # Session remains intact thanks to AOF persistence (--appendonly yes)
  ```
- **Scenario B — App A Down**:
  ```bash
  docker compose stop app-a
  # Nginx fails over to app-b; user remains authenticated
  docker compose start app-a
  ```
- **Scenario C — PostgreSQL Down**:
  ```bash
  docker compose stop postgres
  # /health still returns 200 ok; /services returns 503; DB-dependent routes fail
  docker compose start postgres
  ```
- **Scenario D — Horizontal Scaling (Adding App C)**:
  1. In `docker-compose.yml`, duplicate `app-b` as `app-c` and change `APP_SERVER_ID: app-c` (keep identical `APP_KEY`, `DB_*`, `REDIS_*`, and `SESSION_*`).
  2. In `docker/nginx/default.conf`, add `server app-c:8000 max_fails=2 fail_timeout=10s;` inside `upstream laravel_app`.
  3. Run `docker compose up -d app-c` and `docker compose exec nginx nginx -s reload`.

---

## 15. Viewing Logs

```bash
docker compose logs -f app-a
docker compose logs -f app-b
docker compose logs -f nginx
docker compose logs -f postgres
docker compose logs -f redis
```

---

## 16. Stopping Containers

```bash
docker compose down
```

To also remove the PostgreSQL volume:

```bash
docker compose down -v
```

---

## 17. Troubleshooting

- **Port 80 already in use**: Stop any local web server (Laragon Nginx/Apache, IIS) occupying port 80 before running `docker compose up -d`.
- **419 Page Expired during Phase 1 login on `/`**: Round-robin may route `GET /` to `app-a` and `POST /login` to `app-b`, which lacks the CSRF token stored in `app-a`'s local session. Use `http://localhost/app-a/` to login deterministically on App A during Phase 1.
- **Database connection refused**: Ensure `postgres` is healthy (`docker compose ps`) before running `php artisan migrate --seed`.
