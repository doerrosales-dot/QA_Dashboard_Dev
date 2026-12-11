#!/bin/sh
set -e

cd /var/www/html

PORT="${PORT:-10000}"
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost:$PORT}}"

# The SQLite file lives on the container disk, which resets on every restart,
# so rebuild the schema and the QA Pilot demo data each time the service boots.
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --class=QaPilotSeeder --force
php artisan config:cache

exec php artisan serve --host=0.0.0.0 --port="$PORT"
