
#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-8080}"

sed -i "s/Listen 80/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

php artisan config:clear || true
php artisan view:cache || true

exec apache2-foreground
