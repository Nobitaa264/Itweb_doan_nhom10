#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-8080}"

export DB_CONNECTION="$(printf '%s' "${DB_CONNECTION:-mysql}" | tr -d '[:space:]')"

sed -i "s/Listen 80/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

php artisan config:clear || true
php artisan view:cache || true

if [ -n "${DB_HOST}" ]; then
    php artisan migrate --force
    NEED_SEED=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\San::count() === 0 ? '1' : '0';")
    if [ "${NEED_SEED}" = "1" ]; then
        php artisan db:seed --force
    fi
fi

exec apache2-foreground
