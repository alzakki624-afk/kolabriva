#!/bin/sh
set -eu

if ! [ "${FPM_MAX_CHILDREN:-0}" -ge 8 ] 2>/dev/null; then
    echo "FPM_MAX_CHILDREN harus berupa bilangan bulat minimal 8 karena pm.max_spare_servers bernilai 8." >&2
    exit 64
fi

su -s /bin/sh www-data -c '
    set -eu
    umask 077
    php artisan config:cache
    php artisan route:cache
    chmod 600 bootstrap/cache/*.php
'

exec /usr/sbin/php-fpm84 -F -O
