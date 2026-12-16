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

# Prefer a durable volume-mounted SQLite file when present. Do not wipe the DB
# on boot — only migrate. The 4-week checklist is required for the tracker.
# Demo runs and operators are seeded only when SEED_DEMO_DATA=true.
mkdir -p database
if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
fi

php artisan migrate --force

php artisan db:seed --class=QaPilotMilestoneSeeder --force

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
  php artisan db:seed --class=QaPilotSeeder --force
  php artisan db:seed --class=DeskOperatorSeeder --force
fi

php artisan config:cache

# Process scheduled jobs + queue work alongside the HTTP server on a single dyno.
# For production, prefer a dedicated worker and `php artisan schedule:work`.
( while true; do php artisan schedule:run --verbose --no-interaction; sleep 60; done ) &
( php artisan queue:work --sleep=3 --tries=1 --max-time=3600 ) &

exec php artisan serve --host=0.0.0.0 --port="$PORT"
