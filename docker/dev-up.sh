#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
umask 077
mkdir -p .docker-local

if [ ! -s .docker-local/app-key ]; then
    { printf 'base64:'; openssl rand -base64 32; } > .docker-local/app-key
fi
if [ ! -s .docker-local/db-password ]; then
    openssl rand -hex 32 > .docker-local/db-password
fi
if [ ! -s .docker-local/db-root-password ]; then
    openssl rand -hex 32 > .docker-local/db-root-password
fi

exec docker compose --env-file /dev/null up --detach --build --wait --wait-timeout 120
