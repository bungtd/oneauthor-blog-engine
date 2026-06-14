# ──────────────────────────────────────────
# OneAuthor Blog Engine — Entrypoint
# ──────────────────────────────────────────

#!/bin/bash
set -e

echo "==> OneAuthor Blog Engine — Container starting..."

# Wait for PostgreSQL
if [ -n "$DB_HOST" ] && [ "$DB_CONNECTION" = "pgsql" ]; then
    echo "==> Waiting for PostgreSQL at $DB_HOST:$DB_PORT..."
    until php -r "
        try {
            \$dsn = 'pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE');
            new PDO(\$dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
            echo 'connected';
        } catch (Exception \$e) {
            exit(1);
        }
    " 2>/dev/null; do
        sleep 2
    done
    echo "==> PostgreSQL is ready."
fi

# Run migrations (safe — uses --force in production)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "==> Running database migrations..."
    php artisan migrate --force --no-interaction
fi

# Cache routes, config, events
if [ "${APP_ENV:-local}" = "production" ]; then
    echo "==> Caching configuration..."
    php artisan config:cache
    php artisan route:cache
    php artisan event:cache
fi

echo "==> OneAuthor Blog Engine — Ready."
exec "$@"
