#!/bin/sh
set -eu

APP_KEY=$(cat "${APP_KEY_FILE:?chemin de la clé Laravel requis}")
DB_PASSWORD=$(cat "${DB_PASSWORD_FILE:?chemin du mot de passe MySQL requis}")
: "${APP_KEY:?clé Laravel vide}" "${DB_PASSWORD:?mot de passe MySQL vide}"
export APP_KEY DB_PASSWORD

php artisan migrate --force --no-interaction
php artisan db:seed --class=DockerDemoSeeder --force --no-interaction

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
