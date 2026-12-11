#!/bin/sh
set -e

cd /var/www/html

PORT="${PORT:-10000}"
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost:$PORT}}"

# Ensure APP_KEY is a valid 32-byte base64 key (Render's generateValue creates a non-base64 string).
case "${APP_KEY:-}" in
  base64:*) ;;
  *)
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    ;;
esac

# The SQLite file lives on the container disk, which resets on every restart,
# so rebuild the schema and the QA Pilot demo data each time the service boots.
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --class=QaPilotSeeder --force
php artisan config:cache

exec php artisan serve --host=0.0.0.0 --port="$PORT"
