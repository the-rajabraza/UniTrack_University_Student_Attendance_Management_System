#!/bin/sh
set -eu

echo "[UniTrack] Bootstrapping production container..."

# Ensure runtime storage and cache directories exist with www-data ownership
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Wait until MySQL (`db`) accepts authenticated connections (up to 60 seconds)
echo "[UniTrack] Waiting for MySQL at ${DB_HOST:-db}:${DB_PORT:-3306}..."
RETRIES=30
until php -r '
    $host = getenv("DB_HOST") ?: "db";
    $port = getenv("DB_PORT") ?: "3306";
    $db   = getenv("DB_DATABASE") ?: "";
    $user = getenv("DB_USERNAME") ?: "";
    $pass = getenv("DB_PASSWORD") ?: "";
    try {
        new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
        exit(0);
    } catch (Throwable $e) {
        exit(1);
    }
'; do
    RETRIES=$((RETRIES - 1))
    if [ "$RETRIES" -le 0 ]; then
        echo "[UniTrack] ERROR: Timed out waiting for MySQL connection." >&2
        exit 1
    fi
    sleep 2
done
echo "[UniTrack] MySQL connection established."

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

# Auto-run database migrations and idempotent canonical RoleSeeder on every deploy
echo "[UniTrack] Running database migrations..."
php artisan migrate --force --no-interaction

echo "[UniTrack] Ensuring canonical RBAC roles exist..."
php artisan db:seed --class=RoleSeeder --force --no-interaction

# Optional showcase demo seeder controlled dynamically from Dokploy Environment:
# - Runs automatically when RUN_DEMO_SEEDER=true AND users table is still empty
#   (so subsequent GitHub code deploys never overwrite live edits or duplicate sessions).
# - Set FORCE_DEMO_SEEDER=true only if you intentionally want to re-run AcademicDemoSeeder.
if [ "${RUN_DEMO_SEEDER:-false}" = "true" ]; then
    USER_COUNT=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::query()->count();
    ')

    if [ "${USER_COUNT:-0}" = "0" ] || [ "${FORCE_DEMO_SEEDER:-false}" = "true" ]; then
        echo "[UniTrack] RUN_DEMO_SEEDER=true detected — seeding academic demo dataset..."
        php artisan db:seed --class=AcademicDemoSeeder --force --no-interaction
    else
        echo "[UniTrack] Demo/production users already exist (${USER_COUNT}); skipping demo seeder to preserve database state."
    fi
fi

# Rebuild Laravel production caches against live Dokploy-injected environment variables
echo "[UniTrack] Caching configuration, routes, views, and events..."
php artisan optimize --no-interaction

chown -R www-data:www-data storage bootstrap/cache

echo "[UniTrack] Starting Supervisor (PHP-FPM + Nginx + Queue Worker)..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
