#!/bin/sh
set -e

PORT="${PORT:-8080}"

sed -ri "s/(listen (\[::\]:)?)[0-9]+/\1${PORT}/g" /etc/nginx/sites-available/default

mkdir -p /var/www/html/ROOTIFY/BACKEND/uploads/clinical_images /var/www/html/ROOTIFY/BACKEND/uploads/profiles
chown -R www-data:www-data /var/www/html/ROOTIFY/BACKEND/uploads
chmod -R 775 /var/www/html/ROOTIFY/BACKEND/uploads

php /usr/local/bin/bootstrap_db.php

php-fpm -D
exec nginx -g "daemon off;"
