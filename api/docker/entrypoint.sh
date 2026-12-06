#!/bin/sh
# Waits for the database, runs the migrations, warms the cache, then starts Apache.
set -e

tries=0
until php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration >/tmp/migrate.log 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        cat /tmp/migrate.log
        echo "Database not reachable, giving up." >&2
        exit 1
    fi
    echo "Waiting for the database..."
    sleep 2
done
echo "Database ready, migrations applied."

php bin/console cache:clear --no-interaction >/dev/null
chown -R www-data:www-data var

exec "$@"
