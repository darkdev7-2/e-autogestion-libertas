#!/bin/sh
set -eu

cd "$(dirname "$0")/.."
umask 077
mkdir -p .docker-local

generate_secret() (
    destination=$1
    kind=$2
    if [ -s "$destination" ]; then
        exit 0
    fi

    temporary=$(mktemp "${destination}.XXXXXX")
    trap 'rm -f "$temporary"' EXIT

    case "$kind" in
        app-key)
            {
                printf 'base64:'
                openssl rand -base64 32
            } > "$temporary"
            ;;
        password)
            openssl rand -hex 32 > "$temporary"
            ;;
    esac

    if ! ln "$temporary" "$destination" 2>/dev/null && [ ! -s "$destination" ]; then
        printf 'Impossible de préparer %s\n' "$destination" >&2
        exit 1
    fi
)

generate_secret .docker-local/app-key app-key
generate_secret .docker-local/db-password password
generate_secret .docker-local/db-root-password password

exec docker compose --env-file /dev/null up --detach --build --wait --wait-timeout 120
