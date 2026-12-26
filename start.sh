#!/usr/bin/env bash
# Runs each time the container starts.
set -e

export PORT="${PORT:-10000}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:$PORT}}"

if [ -z "$APP_KEY" ] || [ -z "$DB_URL" ]; then
    echo "SETUP NOT FINISHED: add APP_KEY and DB_URL under Environment, then deploy again."
    exit 1
fi

# Render's Generate button makes the key without this prefix.
case "$APP_KEY" in base64:*) ;; *) export APP_KEY="base64:$APP_KEY" ;; esac

php artisan optimize
php artisan migrate --force

# First start only: sample menu and one admin. The password is shown once, in this log.
if [ "$(php artisan tinker --execute='echo App\Models\User::count();' | tr -dc '0-9')" = "0" ]; then
    php artisan pos:sample --no-interaction || true
    php artisan pos:admin owner --no-interaction
fi

chown -R www-data:www-data storage bootstrap/cache

# Only this port, chosen by the host
echo "Listen $PORT" > /etc/apache2/ports.conf
exec "${WEB_SERVER:-apache2-foreground}"
