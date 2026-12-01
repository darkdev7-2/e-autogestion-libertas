#!/bin/sh
set -eu
APP_KEY=$(cat /run/secrets/app_key)
DB_PASSWORD=$(cat /run/secrets/db_password)
: "${APP_KEY:?}" "${DB_PASSWORD:?}"
export APP_KEY DB_PASSWORD
php artisan migrate --force --no-interaction
php /app/preview/demo.php
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
