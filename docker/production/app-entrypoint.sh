#!/bin/sh
set -eu
cd /var/www/html
export QUEUE_WORKER_ENABLED=${QUEUE_WORKER_ENABLED:-false}
export SCHEDULER_ENABLED=${SCHEDULER_ENABLED:-false}
# Checks only local environment and config: no database or Redis connections.
php /usr/local/bin/validate-runtime.php
[ ! -e bootstrap/cache/config.php ] || { echo 'Runtime configuration error: stale config cache must be removed' >&2; exit 1; }
mkdir -p storage/app/public/certs storage/app/public/importsellercsv storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
# Imported content is provisioned separately; never recursively chown every boot.
for path in storage storage/app storage/app/public storage/app/public/certs storage/app/public/importsellercsv storage/framework storage/framework/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; do
    chown www-data:www-data "$path"
    chmod u+rwX,g+rwX "$path"
done
if [ -L public/storage ]; then
    [ "$(readlink public/storage)" = /var/www/html/storage/app/public ] || { echo 'Runtime configuration error: incorrect public/storage symlink' >&2; exit 1; }
elif [ -e public/storage ]; then
    echo 'Runtime configuration error: public/storage must be a symlink' >&2
    exit 1
else
    ln -s /var/www/html/storage/app/public public/storage
fi
# Explicit runtime boot, failure is fatal. No config cache containing runtime secrets.
php artisan package:discover --ansi
if [ "$#" -eq 1 ] && [ "$1" = apache2-foreground ]; then
    exec /usr/bin/supervisord -c /etc/supervisor/customer.conf
fi
exec docker-php-entrypoint "$@"
