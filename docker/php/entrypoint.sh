#!/bin/sh
set -e

if [ "$1" = 'frankenphp' ]; then
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

    php bin/console app:search:reindex --no-interaction --no-debug

    if [ "${APP_SEED_DEMO:-1}" = '1' ]; then
        php bin/console app:orders:seed --if-empty --no-interaction --no-debug
    fi
fi

exec docker-php-entrypoint "$@"
