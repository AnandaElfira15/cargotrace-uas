#!/bin/sh
# Container start-up: configure port, wait for DB, migrate, optional demo seed, cache config, run Apache.
set -e

PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ -z "$APP_KEY" ]; then
  echo "ERROR: APP_KEY is not set. Run 'php artisan key:generate --show' locally and add it as an environment variable." >&2
  exit 1
fi

php artisan package:discover --ansi

# The database may still be starting: retry migrations for up to ~90 seconds.
tries=0
until php artisan migrate --force; do
  tries=$((tries + 1))
  if [ "$tries" -ge 30 ]; then
    echo "ERROR: database not reachable after $tries attempts. Check DB_* variables." >&2
    exit 1
  fi
  echo "Waiting for database ($tries/30)..."
  sleep 3
done

if [ "$SEED_DEMO" = "true" ]; then
  php artisan cargotrace:seed-demo
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
