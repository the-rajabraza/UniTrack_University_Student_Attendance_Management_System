# UniTrack — Production Deployment & Maintenance Runbook (Docker + Dokploy)

> **Target Platform**: Docker Compose on **Dokploy** (Traefik HTTPS reverse proxy + Let's Encrypt SSL)
> **Application Domain**: Configured dynamically via Dokploy (`https://unitrack.example.com`)
> **phpMyAdmin Domain**: Configured dynamically via Dokploy (`https://db.unitrack.example.com/`)
> **Database Isolation**: Private MySQL `8.4` (`unitrack_internal` network only — **zero public ports**)

---

## 1. Production Architecture Overview

UniTrack deploys as a clean **3-service Docker Compose stack** defined in [docker-compose.yml](../docker-compose.yml) and built via the multi-stage [Dockerfile](../Dockerfile):

```mermaid
flowchart LR
    User["Users (Admin / Teacher / Student)"] -->|"HTTPS 443"| Traefik["Dokploy Traefik Reverse Proxy\n(TLS + Let's Encrypt)"]
    DBA["Database Admin"] -->|"HTTPS 443 + Basic Auth"| Traefik

    Traefik -->|"unitrack.example.com\n-> port 80"| App["app\nNginx + PHP 8.3-FPM\n+ Supervisor queue:work"]
    Traefik -->|"db.unitrack.example.com\n-> port 80"| PMA["phpmyadmin\nphpMyAdmin 5\n(PMA_ARBITRARY=0)"]

    App -->|"unitrack_internal\nTCP 3306"| DB["db\nMySQL 8.4 LTS\n(Private — No Public Port)"]
    PMA -->|"unitrack_internal\nTCP 3306"| DB

    DB --- VolDB[("Persistent Volume\nunitrack_mysql_data")]
    App --- VolStorage[("Persistent Volume\nunitrack_storage")]
```

### How Code Updates vs. Data Persistence Work

| Component | Persistent? | Behavior on `git push` Redeploy |
| :--- | :--- | :--- |
| **Application Code** (`app/`, `resources/`, `public/build/`, `vendor/`) | **No (Stateless Image)** | Rebuilt fresh from GitHub on every deploy (`oven/bun:1-alpine` builds Vite assets → `composer:2` installs `--no-dev` → `php:8.3-fpm-alpine` packages runtime). Your pushed changes are guaranteed to go live cleanly. |
| **MySQL Database** (`unitrack_mysql_data`) | **Yes (Named Volume)** | Survives every GitHub push, container restart, and image rebuild. New migrations run automatically (`php artisan migrate --force`) without touching existing records. |
| **Uploaded/Generated Storage** (`unitrack_storage`) | **Yes (Named Volume)** | Mounted at `/var/www/html/storage/app` so runtime storage persists across container rebuilds. |
| **Environment Secrets** | **Injected Dynamically** | Managed exclusively inside **Dokploy → Environment**. Zero `.env` files are ever committed to Git or baked into Docker images. |

### Inside the `app` Container
Supervisor ([docker/supervisor/supervisord.conf](../docker/supervisor/supervisord.conf)) keeps three processes running cleanly inside `app`:
1. **`php-fpm`** — Serves Laravel 13 on `127.0.0.1:9000` with OPcache tuned for immutable production containers ([docker/php/production.ini](../docker/php/production.ini)) and `clear_env = no` ([docker/php/fpm-pool.conf](../docker/php/fpm-pool.conf)).
2. **`nginx`** — Serves `/var/www/html/public`, sets 1-year immutable caching on Vite hashed bundles (`/build/assets/`), blocks hidden files (`.env`, `.git`), and proxies PHP to FPM ([docker/nginx/default.conf](../docker/nginx/default.conf)).
3. **`laravel-queue`** — Runs `php artisan queue:work database --sleep=3 --tries=3 --max-time=3600` continuously so `ShouldQueue` attendance-shortage and leave-workflow emails never block HTTP requests.

---

## 2. Pre-Deployment Checklist (Generate Strong Secrets)

Never reuse local development passwords or commit `.env` to GitHub. Generate fresh cryptographic values locally before configuring Dokploy:

```bash
# 1. Generate a fresh Laravel APP_KEY (copy the full `base64:...` output)
php artisan key:generate --show

# 2. Generate a strong 32-byte MySQL application user password (DB_PASSWORD)
openssl rand -base64 32

# 3. Generate a DIFFERENT strong 32-byte MySQL root password (DB_ROOT_PASSWORD)
openssl rand -base64 32
```

> [!IMPORTANT]
> Avoid raw `$` characters inside passwords pasted into Docker Compose environment files (or escape them as `$$`), because Docker Compose interprets `$VAR` syntax during variable interpolation. Alphanumeric + URL-safe base64 passwords (`openssl rand -base64 32 | tr -d '/+='`) are 100% safe and high-entropy.

---

## 3. Step-by-Step Dokploy Deployment

### Step 1 — Create the Compose Project in Dokploy
1. In your Dokploy dashboard, open your project and click **Create Service → Compose**.
2. Name the service `unitrack` and choose **Docker Compose** as the compose type.
3. Under **Provider → GitHub**, connect your repository and select the production branch (`main`).
4. Set **Compose Path** to `./docker-compose.yml`.

### Step 2 — Configure Dynamic Environment Variables
1. Open the **Environment** tab of the Dokploy Compose service.
2. Copy the template from [.env.production.example](../.env.production.example) and paste it into Dokploy.
3. Replace every `CHANGE_ME_*` value with your real production secrets:
   - `APP_KEY` — from `php artisan key:generate --show`
   - `APP_URL=https://unitrack.example.com` *(replace with your real application HTTPS domain)*
   - `APP_TIMEZONE=Asia/Karachi` *(single source of truth — automatically applies to `app`, `db`, and `phpmyadmin`)*
   - `DB_DATABASE=unitrack_prod`
   - `DB_USERNAME=unitrack_app`
   - `DB_PASSWORD` — your strong 32-char application password
   - `DB_ROOT_PASSWORD` — your separate strong 32-char root password
   - `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS` (or temporarily set `MAIL_MAILER=log` if you want to verify deployment before connecting SMTP)
   - `PMA_ABSOLUTE_URI=https://db.unitrack.example.com/` *(replace with your real phpMyAdmin HTTPS domain)*
4. Choose your initial data mode via `RUN_DEMO_SEEDER`:
   - **`RUN_DEMO_SEEDER=false` (Recommended for real production)**: Starts with a clean database containing only the 3 canonical RBAC roles (`admin`, `teacher`, `student`). You then create your real Administrator via CLI (Step 5).
   - **`RUN_DEMO_SEEDER=true` (Academic showcase / live demo)**: Automatically seeds 3 departments, 2 semesters, 6 courses, 6 sections, 1 admin, 4 teachers, 30 students, attendance sessions, and sample leave requests **only when the `users` table is empty** (subsequent Git pushes will **not** overwrite or duplicate data).
5. Click **Save**.

### Step 3 — Attach Domains & HTTPS (SSL)
Ensure DNS `A` records for both subdomains point to your Dokploy server's public IP address:
- `unitrack.example.com` → Server IP
- `db.unitrack.example.com` → Server IP

Then configure **Domains** in Dokploy:

| Service Name | Host | Container Port | HTTPS / Certificate |
| :--- | :--- | :--- | :--- |
| `app` | `unitrack.example.com` | `80` | Enabled (Let's Encrypt) |
| `phpmyadmin` | `db.unitrack.example.com` | `80` | Enabled (Let's Encrypt) |

> [!WARNING]
> **Strongly Recommended Security Layer for phpMyAdmin**: Even though `db` has zero public ports and `phpmyadmin` is locked to `PMA_ARBITRARY=0` (internal `db` host only), protect your phpMyAdmin domain (`https://db.unitrack.example.com/`) with **Dokploy / Traefik Basic Auth Middleware** (or IP allowlisting) so unauthorized visitors cannot even reach the phpMyAdmin login page.

### Step 4 — Deploy & Watch Bootstrapping
1. Click **Deploy** in Dokploy.
2. Docker builds Stage 1 (`oven/bun:1-alpine` → `bun run build`), Stage 2 (`composer:2` → `--no-dev`), and Stage 3 (`php:8.3-fpm-alpine`).
3. On container startup, [docker/entrypoint.sh](../docker/entrypoint.sh) automatically:
   - Waits for MySQL (`db:3306`) to pass health checks and accept PDO connections.
   - Runs `php artisan storage:link --force`.
   - Runs `php artisan migrate --force --no-interaction`.
   - Runs `php artisan db:seed --class=RoleSeeder --force --no-interaction`.
   - Conditionally seeds `AcademicDemoSeeder` if `RUN_DEMO_SEEDER=true` and `users` is empty.
   - Runs `php artisan optimize` (config, route, view, and event caching).
   - Launches Supervisor (`php-fpm`, `nginx`, and `laravel-queue`).
4. Verify the health endpoint returns HTTP `200 OK`:
   - `https://unitrack.example.com/up`
5. Open `https://unitrack.example.com/` and verify the dark cozy login portal renders cleanly over HTTPS with zero mixed-content warnings.

### Step 5 — Provision Your Production Administrator (`RUN_DEMO_SEEDER=false`)
Open a terminal inside the running `app` container via **Dokploy → Terminal** (selecting the `app` service) and run:

```bash
php artisan unitrack:create-admin
```

Or pass flags non-interactively:

```bash
php artisan unitrack:create-admin \
  --name="Dr. System Admin" \
  --employee-id="ADM-0001" \
  --email="admin@example.com" \
  --password="YourStrongAdminPassword!2026"
```

- `--email` is optional (omit it if the account does not need email notifications or password resets).
- The command automatically enforces strict validation, ensures canonical roles exist, assigns the `admin` role server-side, and hashes the password with configured Bcrypt rounds (`12`).

---

## 4. Ongoing Production Operations & Maintenance

### Deploying Code Updates (Zero Data Loss)
1. Push your tested changes to GitHub (`git push origin main`).
2. Click **Deploy** in Dokploy (or enable Dokploy's GitHub Auto-Deploy webhook).
3. Dokploy rebuilds the `app` image with fresh code and Bun-compiled assets, swaps the `app` container, automatically applies any new Laravel migrations, refreshes `php artisan optimize`, and leaves `unitrack_mysql_data` untouched.

### Manual MySQL Backup (`mysqldump`)
Run a consistent snapshot directly from the private `db` container (replace `<db_container>` with the running MySQL container name from `docker ps`):

```bash
docker exec <db_container> sh -c \
  'mysqldump --single-transaction --routines --triggers -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
  | gzip > "unitrack-backup-$(date +%F-%H%M).sql.gz"
```

Schedule this via Dokploy's built-in **Database / Volume Backups** or host cron to retain daily encrypted backups off-server.

### Restoring a MySQL Backup
```bash
gunzip -c unitrack-backup-YYYY-MM-DD-HHMM.sql.gz \
  | docker exec -i <db_container> sh -c \
    'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'
```

### Monitoring Email Queue & Failed Jobs
Because `AttendanceShortageNotification`, `LeaveRequestSubmittedNotification`, and `LeaveRequestStatusNotification` implement `ShouldQueue` (`$tries = 3`, `$backoff = 60`), temporary SMTP outages never lose alerts or slow down attendance marking:

```bash
# Inside the `app` container terminal:
php artisan queue:failed           # List any failed mail jobs & error traces
php artisan queue:retry all        # Retry all failed jobs after fixing SMTP credentials
php artisan queue:monitor database # Check pending job depth
```

### Inspecting Logs & Clearing Caches
- **Runtime Logs**: Available directly in **Dokploy → Logs** (`LOG_CHANNEL=stderr` streams Laravel, Nginx, PHP-FPM, and Supervisor logs cleanly to Docker stdout/stderr). Every service in `docker-compose.yml` enforces Docker log rotation (`max-size: 5m`, `max-file: 2`, max `10 MB` per service) so logs never fill host disk space. When `MAIL_MAILER=log`, set `MAIL_LOG_CHANNEL=mail_stderr` to view emails live in Dokploy Logs, or `MAIL_LOG_CHANNEL=null` to discard silently.
- **Clear & Rebuild Caches** (only needed if you change runtime env vars without redeploying):
  ```bash
  php artisan optimize:clear
  php artisan optimize
  ```

---

## 5. Production Security Checklist
- [x] `APP_ENV=production` and `APP_DEBUG=false`
- [x] `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=lax`
- [x] Traefik proxy headers trusted via `$middleware->trustProxies(at: '*')` in [bootstrap/app.php](../bootstrap/app.php)
- [x] Zero `.env` files committed to Git or bundled into Docker images
- [x] MySQL `db` container isolated on private `unitrack_internal` network (no host port `3306` exposed)
- [x] phpMyAdmin locked to `PMA_ARBITRARY=0` and routed solely over HTTPS (`PMA_ABSOLUTE_URI` configured in Dokploy)
- [x] Dedicated least-privilege MySQL application user (`DB_USERNAME`) separated from `DB_ROOT_PASSWORD`
- [x] Strong password validation, CSRF protection, RBAC middleware/policies, rate limits, and immutable `attendance_audits` ledger active
