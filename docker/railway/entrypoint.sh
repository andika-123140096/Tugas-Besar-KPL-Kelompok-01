#!/bin/sh
set -eu

export PORT="${PORT:-8080}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "Invalid PORT value." >&2
        exit 1
        ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo "PORT must be between 1 and 65535." >&2
    exit 1
fi

export APP_ENV="${APP_ENV:-staging}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export LOG_LEVEL="${LOG_LEVEL:-warning}"
export HASH_DRIVER="${HASH_DRIVER:-argon2id}"
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export SESSION_LIFETIME="${SESSION_LIFETIME:-120}"
export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-true}"
export SESSION_HTTP_ONLY="${SESSION_HTTP_ONLY:-true}"
export SESSION_SAME_SITE="${SESSION_SAME_SITE:-lax}"
export CACHE_STORE="${CACHE_STORE:-database}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export MAIL_MAILER="${MAIL_MAILER:-log}"

export DB_CONNECTION="${DB_CONNECTION:-mysql}"
export DB_HOST="${DB_HOST:-${MYSQLHOST:-}}"
export DB_PORT="${DB_PORT:-${MYSQLPORT:-3306}}"
export DB_DATABASE="${DB_DATABASE:-${MYSQLDATABASE:-}}"
export DB_USERNAME="${DB_USERNAME:-${MYSQLUSER:-}}"
export DB_PASSWORD="${DB_PASSWORD:-${MYSQLPASSWORD:-}}"

envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf
nginx -t

mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown www-data:www-data \
    /var/www/html/storage \
    /var/www/html/storage/app \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

if [ -n "${DB_HOST:-}" ] && [ "$DB_CONNECTION" = "mysql" ]; then
    attempt=0
    until php -r '
        $host = getenv("DB_HOST");
        $port = getenv("DB_PORT") ?: "3306";
        $db = getenv("DB_DATABASE");
        $user = getenv("DB_USERNAME");
        $pass = getenv("DB_PASSWORD");
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable) {
            exit(1);
        }
    ' >/dev/null 2>&1; do
        attempt=$((attempt + 1))
        if [ "$attempt" -ge 30 ]; then
            echo "Database connection timed out." >&2
            exit 1
        fi
        sleep 2
    done
fi

run_as_www() {
    su -s /bin/sh www-data -c "cd /var/www/html && $1"
}

run_as_www "php artisan migrate --force --no-interaction"
run_as_www "php artisan db:seed --class=StoreSettingSeeder --force --no-interaction"

if [ -n "${OWNER_FULL_NAME:-}" ] && [ -n "${OWNER_USERNAME:-}" ] && [ -n "${OWNER_PHONE:-}" ] && [ -n "${OWNER_PASSWORD:-}" ]; then
    run_as_www "php artisan db:seed --class=OwnerSeeder --force --no-interaction"
else
    echo "OwnerSeeder skipped: set OWNER_FULL_NAME, OWNER_USERNAME, OWNER_PHONE, and OWNER_PASSWORD to seed initial owner." >&2
fi

unset OWNER_FULL_NAME OWNER_USERNAME OWNER_PHONE OWNER_PASSWORD

run_as_www "php artisan optimize --no-interaction"

exec "$@"
